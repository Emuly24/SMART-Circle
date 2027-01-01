#!/usr/bin/env python3
"""The voices of the film files: reads lines as JSON on stdin and writes one WAV for each. Developers only.

  python3 tools/film-voice.py <model folder> <out folder> < [{"who": "maria", "text": "..."}]
  prints [{"file": "...", "ms": 1234, "env": [[how far the mouth is open, how round], ... 30 a second]}]

Everyone has a voice of their own; a line without "who" is the narrator. Lines that were spoken before are kept in the out folder.
A line that a person has recorded (VOICE_RECORDED=folder, filled by film-record.py) is used in place of the computer voice.
The model folder holds model.onnx and voices.npz of Kokoro-82M (Apache-2.0); see docs/story.md. Needs kokoro-onnx and soundfile.
"""
import hashlib
import json
import os
import re
import sys
from pathlib import Path

import numpy as np
import soundfile as sf
from kokoro_onnx import Kokoro

LANG = 'en-gb'
# who => [voice, speed, pitch]. The storyteller ('') and the lead tutor are one person, the founder, so they have one voice. Nobody else sounds like him. Pitch 1.06 is a semitone higher: younger.
VOICES = {
    '': ['am_michael', 1.08, 1.0], 'maria': ['bf_emma', 1.04, 1.05], 'alice': ['bf_lily', 1.04, 1.13], 'taina': ['af_bella', 1.04, 1.0], 'lead': ['am_michael', 1.08, 1.0], 'maupo': ['bm_fable', 1.05, 1.06],
    'sokoloku': ['af_kore', 1.0, 1.0], 'kanthuzi': ['bm_lewis', 1.04, .95], 'amayi': ['af_sarah', 1.1, .93], 'abambo': ['am_onyx', 1.12, .95], 'nelson': ['bm_daniel', 1.04, .96], 'francis': ['am_puck', 1.05, 1.05],
    'aaron': ['am_liam', 1.04, 1.07], 'tasneem': ['bf_alice', 1.04, 1.0], 'angella': ['af_nova', 1.05, 1.0],
}
FPS = 30

# Names and Chichewa words, as they are said (IPA). Everything else follows the rules of English.
SAID = {
    'Mwadzuka bwanji': 'mwadzˈuːka bwˈandʒi', 'Chichewa': 'tʃˌiːtʃˈɛwa', 'Amayi': 'amˈaji', 'Maria': 'mæɹˈiːə', 'Mangani': 'maŋɡˈaːni', 'Chisale': 'tʃisˈaːle', 'Nelson Osman': 'nˈɛlsən ˈɒzman', 'Aaron': 'ˈɛəɹən', 'Maupo': 'maˈuːpo',
    'Blessings Emulyn': 'blˈɛsɪŋz ˈɛmʊlɪn', 'Taina': 'taˈiːna', 'Sokoloku': 'sˌokolˈoːku', 'Inde': 'ˈinde', 'Malawi': 'malˈaːwi', 'Zomba': 'zˈɒmba', 'Blantyre': 'blˈantaɪə', 'Lilongwe': 'lilˈɒŋɡweɪ',
}
# Written for the eye, changed for the ear.
READ = [(r'\bMrs\.', 'Missis'), (r'\bMr\.', 'Mister'), (r'\b0?(\d{1,2}):0?(\d{1,2})\b', r'\1 minutes \2'), (r'[“”"]', ''), ('’', "'"), (r'\bPDF\b', 'P D F'), (r'\bQR\b', 'Q R'), (r'\bNCHE\b', 'N C H E'), (r'…', '.'), (r'\s+', ' ')]


def sounds(k: Kokoro, text: str) -> str:
    for a, b in READ:
        text = re.sub(a, b, text)
    out = []
    for part in re.split('(' + '|'.join(map(re.escape, SAID)) + ')', text):
        if part in SAID:
            out.append(SAID[part])
        elif re.search(r'\w', part):
            said = k.tokenizer.phonemize(part.strip(), LANG)
            out.append((' ' if part[0] == ' ' and out else '') + said + (' ' if part[-1] == ' ' else ''))
        else:
            out.append(part)
    return ''.join(out).strip()


def mouth(audio: np.ndarray, rate: int) -> list:
    """How far a mouth is open (loudness) and how round (dark sounds like o and u), 30 times a second."""
    step, out = rate // FPS, []
    size = np.array([float(np.sqrt(np.mean(audio[i:i + step] ** 2))) for i in range(0, len(audio), step)])
    top = max(.01, float(np.percentile(size, 92)))
    for n, loud in enumerate(size):
        piece = audio[n * step:n * step + step * 2]
        power = np.abs(np.fft.rfft(piece * np.hanning(len(piece)))) if len(piece) > 64 else np.ones(33)
        freq = np.linspace(0, rate / 2, len(power))
        centre = float((power * freq).sum() / max(1e-9, power.sum()))
        out.append([round(0 if loud < top * .08 else min(1.0, (loud / top) ** .75), 2), round(min(1.0, max(0.0, (1900 - centre) / 1300)), 2)])
    return out


def main() -> None:
    model, folder = Path(sys.argv[1]), Path(sys.argv[2])
    folder.mkdir(parents=True, exist_ok=True)
    k, result = None, []
    for item in json.load(sys.stdin):
        voice, speed, pitch = VOICES[item.get('who') or '']
        speed = round(speed * float(item.get('pace') or 1), 3)  # the direction of a line: below 1 is slower, such as tired or moved
        key = hashlib.sha256(json.dumps([item['text'], voice, speed, pitch, SAID, READ], ensure_ascii=False).encode()).hexdigest()[:20]
        file = folder / f'{key}.wav'
        real = Path(os.environ.get('VOICE_RECORDED', '')) / (hashlib.sha256(json.dumps([item.get('who') or '', item['text']], ensure_ascii=False).encode()).hexdigest()[:20] + '.wav')
        if real.is_file():
            file = real
        if not file.exists():
            k = k or Kokoro(str(model / 'model.onnx'), str(model / 'voices.npz'))
            pieces = []
            for sentence in re.findall(r'[^.!?]+[.!?]*[”"]?(?:\s|$)|[^.!?]+$', item['text'].replace('Mrs.', 'Mrs').replace('Mr.', 'Mr')):
                if re.search(r'\w', sentence):
                    audio, rate = k.create(sounds(k, re.sub(r'\bMrs\b', 'Missis', re.sub(r'\bMr\b', 'Mister', sentence.strip()))), voice=voice, speed=speed / pitch, is_phonemes=True)
                    heard = np.flatnonzero(np.abs(audio) > .012)
                    audio = audio[max(0, heard[0] - 500):heard[-1] + 1800] if len(heard) else audio
                    pieces += [audio, np.zeros(int(rate * .16), dtype=np.float32)]
            audio = np.concatenate(pieces[:-1])
            if pitch != 1:  # played a little faster or slower: higher or lower, in the same time
                audio = np.interp(np.arange(0, len(audio) - 1, pitch), np.arange(len(audio)), audio).astype(np.float32)
            loud = float(np.sqrt(np.mean(audio[np.abs(audio) > .02] ** 2)))
            sf.write(file, np.clip(audio * (.13 / max(.01, loud)), -.97, .97), rate)
        audio, rate = sf.read(file, dtype='float32')
        result.append({'file': str(file), 'ms': round(len(audio) / rate * 1000), 'env': mouth(audio, rate)})
    json.dump(result, sys.stdout)


if __name__ == '__main__':
    main()
