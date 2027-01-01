#!/usr/bin/env python3
"""Cuts a recording of a real person into the lines of the film. Developers only.

  python3 tools/film-record.py <recorded folder> <sound file> [pieces, such as 1,3] < [{"who": "osman", "text": "..."}]

Each scene is one sound file; its lines stand in order, with about two seconds of silence between them (at least GAP). Each line becomes one WAV,
cleaned a little and as loud as the other voices. film-voice.py then takes it in place of the computer voice wherever the same person says the
same words (VOICE_RECORDED=folder). When a line was said twice, the third argument names the pieces to keep. Keep the folder out of the repository:
a voice belongs to the one who speaks. Needs ffmpeg, numpy and soundfile.
"""
import hashlib
import io
import json
import subprocess
import sys
from pathlib import Path

import numpy as np
import soundfile as sf

RATE, GAP, STEP = 24000, 1.1, .02
# Rumble and hiss away, and quiet and loud words a little closer together.
CLEAN = 'highpass=f=75,afftdn=nr=10:nf=-45,acompressor=threshold=-22dB:ratio=2.2:attack=8:release=140'


def key(who: str, text: str) -> str:
    return hashlib.sha256(json.dumps([who or '', text], ensure_ascii=False).encode()).hexdigest()[:20] + '.wav'


def pieces(audio: np.ndarray) -> list:
    """From and to (samples) of each part that was spoken, parted by GAP seconds of silence."""
    n = int(RATE * STEP)
    size = np.array([float(np.sqrt(np.mean(audio[i:i + n] ** 2))) for i in range(0, len(audio) - n, n)])
    quiet, loud = float(np.percentile(size, 10)), float(np.percentile(size, 95))
    spoken = np.flatnonzero(size > max(quiet * 2.5, quiet + (loud - quiet) * .06))
    found = []
    for i in spoken:
        if found and i - found[-1][1] <= GAP / STEP:
            found[-1][1] = i
        else:
            found.append([i, i])
    # A click or a breath is not a line.
    return [(max(0, a * n - int(.06 * RATE)), min(len(audio), (b + 1) * n + int(.12 * RATE))) for a, b in found if np.count_nonzero((spoken >= a) & (spoken <= b)) * STEP > .25]


def main() -> None:
    folder, source = Path(sys.argv[1]), sys.argv[2]
    lines = json.load(sys.stdin)
    r = subprocess.run(['ffmpeg', '-loglevel', 'error', '-i', source, '-vn', '-af', CLEAN, '-ac', '1', '-ar', str(RATE), '-f', 'wav', '-'], capture_output=True)
    if r.returncode:
        sys.exit(r.stderr.decode())
    audio, _ = sf.read(io.BytesIO(r.stdout), dtype='float32')
    cuts = pieces(audio)
    for i, (a, b) in enumerate(cuts, 1):
        print(f'piece {i}: {a / RATE:.1f} to {b / RATE:.1f} s')
    if len(sys.argv) > 3:
        cuts = [cuts[int(i) - 1] for i in sys.argv[3].split(',')]
    if len(cuts) != len(lines):
        sys.exit(f'{len(cuts)} pieces for {len(lines)} lines: name the pieces to keep, in the order of the lines. Nothing was saved.')
    folder.mkdir(parents=True, exist_ok=True)
    for (a, b), line in zip(cuts, lines):
        part = audio[a:b].copy()
        fade = int(.02 * RATE)
        part[:fade] *= np.linspace(0, 1, fade)
        part[-fade:] *= np.linspace(1, 0, fade)
        heard = np.abs(part) > float(np.abs(part).max()) * .05
        part *= .13 / max(1e-4, float(np.sqrt(np.mean(part[heard] ** 2))))
        sf.write(folder / key(line.get('who'), line['text']), np.clip(part, -.97, .97), RATE)
        print(f"{line.get('who') or 'storyteller'} {len(part) / RATE:.1f} s: {line['text']}")


if __name__ == '__main__':
    main()
