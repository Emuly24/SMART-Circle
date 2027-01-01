#!/usr/bin/env python3
"""Mixes the sound of a film: the spoken lines, quiet music and small effects. Developers only.

  python3 tools/film-sound.py <out.wav> < {"total": s, "said": [{"a": s, "file": "..."}], "cues": [[s, name]], "moods": [[s, name]]}

The music and every effect are made here by adding waves: nothing comes from outside, so there is nothing to license.
"""
import json
import sys

import numpy as np
import soundfile as sf

RATE = 48000
SONG = json.load(sys.stdin)
TOTAL = int((SONG['total'] + .2) * RATE)
music, effects, voice = (np.zeros(TOTAL, dtype=np.float32) for _ in range(3))
noise = np.random.default_rng(7)


def put(track, at, wave, gain=1.0):
    i = int(at * RATE)
    if 0 <= i < TOTAL:
        part = wave[:TOTAL - i]
        track[i:i + len(part)] += part * gain


def line(seconds):
    return np.arange(int(seconds * RATE)) / RATE


def hz(note):
    return 440 * 2 ** ((note - 69) / 12)


def pluck(note, seconds=1.1):
    """A thumb piano: a warm tone with two high ones that fade fast."""
    t, f = line(seconds), hz(note)
    return ((np.sin(2 * np.pi * f * t) * np.exp(-t * 4.2) + .28 * np.sin(2 * np.pi * f * 3.01 * t) * np.exp(-t * 11) + .1 * np.sin(2 * np.pi * f * 6.2 * t) * np.exp(-t * 26)) * np.minimum(1, t * 300)).astype(np.float32)


def bass(note, seconds=.7):
    t, f = line(seconds), hz(note)
    return ((np.sin(2 * np.pi * f * t) + .25 * np.sin(4 * np.pi * f * t)) * np.exp(-t * 4) * np.minimum(1, t * 90)).astype(np.float32)


def pad(notes, seconds):
    t = line(seconds)
    return (sum(np.sin(2 * np.pi * hz(n) * t + i) + .3 * np.sin(2 * np.pi * hz(n) * 2.003 * t) for i, n in enumerate(notes)) * np.minimum(1, np.minimum(t * 1.2, (seconds - t) * 1.2)) / len(notes)).astype(np.float32)


def shaker():
    t = line(.07)
    w = noise.normal(size=len(t))
    return (np.diff(w, prepend=0) * np.exp(-t * 60)).astype(np.float32)


CHORDS = {'bright': [[60, 64, 67, 72], [55, 62, 67, 71], [57, 64, 69, 72], [53, 60, 65, 69]], 'low': [[57, 60, 64, 69], [53, 57, 60, 65], [50, 57, 62, 65], [52, 59, 64, 67]], 'lift': [[62, 66, 69, 74], [57, 64, 69, 73], [59, 66, 71, 74], [55, 62, 67, 71]]}
PICK = {'bright': [0, 2, 1, 3, 2, 1, 3, 2], 'low': [0, None, 2, None, 1, None, 3, None], 'lift': [0, 2, 3, 2, 1, 3, 2, 3]}
BEAT = 60 / 104 / 2
kept = {}
n = 0
while n * BEAT < SONG['total']:
    at = n * BEAT
    mood = [m for s, m in SONG['moods'] if s <= at + .05][-1]
    chord, step = CHORDS[mood][n // 16 % 4], n % 8
    tone = PICK[mood][step]
    if tone is not None:
        note = chord[tone] + (12 if mood == 'lift' and step in (3, 7) else 0)
        put(music, at + (.012 if n % 2 else 0), kept.setdefault(note, pluck(note)), .34 if step % 4 == 0 else .24)
    if step in (0, 5) and mood != 'low' or n % 16 == 0:
        put(music, at, kept.setdefault(('b', chord[0]), bass(chord[0] - 24)), .42)
    if mood != 'low':
        put(music, at, shaker(), .035 if n % 2 else .055)
    if n % 16 == 0:
        put(music, at, pad(chord[:3], 16 * BEAT + .6), .1 if mood != 'low' else .17)
    n += 1
fade = int(1.6 * RATE)
music[-fade:] *= np.linspace(1, 0, fade)


def sweep(a, b, seconds, fall):
    t = line(seconds)
    return (np.sin(2 * np.pi * (a * t + (b - a) * t * t / 2 / seconds)) * np.exp(-t * fall) * np.minimum(1, t * 400)).astype(np.float32)


def effect(name):
    if name == 'pop':
        return sweep(260, 720, .16, 16) * .4
    if name == 'tap':
        return sweep(900, 620, .05, 70) * .22
    if name == 'tick':
        return np.concatenate([sweep(1046, 1046, .08, 20) * .26, sweep(1568, 1568, .3, 11) * .26])
    if name == 'ring':
        t = line(1.3)
        return (np.sin(2 * np.pi * np.where((t * 14).astype(int) % 2 == 0, 880, 1108) * t) * ((t % .65) < .42) * .12).astype(np.float32)
    if name == 'joy':
        w = np.zeros(int(1.6 * RATE), dtype=np.float32)
        for i, note in enumerate([72, 76, 79, 84, 88, 91]):
            p = pluck(note, 1.0)
            j = int(i * .07 * RATE)
            w[j:j + len(p)] += p[:len(w) - j] * .34
        return w
    if name == 'bell':  # a school bell, three strokes
        w = np.zeros(int(1.5 * RATE), dtype=np.float32)
        t = line(.8)
        stroke = sum(np.sin(2 * np.pi * f * t) * np.exp(-t * d) for f, d in [(1180, 6), (2370, 9), (3160, 13)]).astype(np.float32) * .07
        for i in range(3):
            j = int(i * .3 * RATE)
            w[j:j + len(stroke)] += stroke
        return w
    if name == 'back':  # a lesson that runs backwards
        return sum((np.pad(sweep(500 + 260 * i, 1100 + 260 * i, .14, 5), (int(i * .16 * RATE), int((4 - i) * .16 * RATE))) for i in range(5))) * .16
    if name == 'night':  # crickets
        t = line(7)
        return (np.sin(2 * np.pi * 4300 * t) * (np.sin(2 * np.pi * 21 * t) > 0) * ((t % .9) < .34) * .03 * np.minimum(1, (7 - t) / 2)).astype(np.float32)
    t = line(.42)  # whoosh: air that comes and goes
    w = np.convolve(noise.normal(size=len(t)), np.ones(28) / 28, 'same')
    return (w * np.sin(np.pi * t / .42) ** 2 * .42).astype(np.float32)


for at, name in SONG['cues']:
    put(effects, max(0, at), effect(name))

duck = np.ones(TOTAL // 480 + 1, dtype=np.float32)  # 100 values a second: the music steps back while somebody speaks
for said in SONG['said']:
    if not said.get('file'):
        continue
    audio, rate = sf.read(said['file'], dtype='float32')
    put(voice, said['a'], np.interp(np.arange(int(len(audio) * RATE / rate)) * rate / RATE, np.arange(len(audio)), audio).astype(np.float32))
    duck[int(max(0, said['a'] - .15) * 100):int((said['a'] + len(audio) / rate + .15) * 100)] = .36
duck = np.convolve(np.pad(duck, 15, 'edge'), np.ones(31) / 31, 'valid')
gain = np.interp(np.arange(TOTAL) / 480, np.arange(len(duck)), duck).astype(np.float32)
mix = voice * 1.55 + music * .24 * gain + effects * .42 * (.45 + .55 * gain)
sf.write(sys.argv[1], np.tanh(mix * 1.05), RATE)
