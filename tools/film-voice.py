#!/usr/bin/env python3
"""The narrator of the film files: reads sentences as JSON on stdin and writes one WAV for each. Developers only.

  python3 tools/film-voice.py <model folder> <out folder> < [{"text": "..."}]     prints [{"file": "...", "ms": 1234}]

The model folder holds model.onnx and voices.npz of Kokoro-82M (Apache-2.0); see docs/story.md. Needs kokoro-onnx and soundfile.
"""
import json
import re
import sys
from pathlib import Path

import numpy as np
import soundfile as sf
from kokoro_onnx import Kokoro

VOICE, LANG, SPEED = 'bf_emma', 'en-gb', 1.0

# Names and Chichewa words, as they are said (IPA). Everything else follows the rules of English.
SAID = {
    'Mwadzuka bwanji': 'mwadzˈuːka bwˈandʒi', 'Chichewa': 'tʃˌiːtʃˈɛwa', 'Amayi': 'amˈaji', 'Tadala': 'tadˈaːla', 'Maupo': 'maˈuːpo',
    'Taina': 'taˈiːna', 'Osman': 'ˈɒzman', 'Sokoloku': 'sˌokolˈoːku', 'Malawi': 'malˈaːwi', 'Zomba': 'zˈɒmba', 'Blantyre': 'blˈantaɪə', 'Lilongwe': 'lilˈɒŋɡweɪ',
}
# Written for the eye, changed for the ear.
READ = [(r'\bMrs\.', 'Missis'), (r'\bMr\.', 'Mister'), (r'\b0?(\d{1,2}):0?(\d{1,2})\b', r'\1 minutes \2'), (r'[“”"]', ''), ('’', "'"), (r'\bPDF\b', 'P D F'), (r'\bQR\b', 'Q R'), (r'\bNCHE\b', 'N C H E'), (r'\s+', ' ')]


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


def main() -> None:
    model, folder = Path(sys.argv[1]), Path(sys.argv[2])
    folder.mkdir(parents=True, exist_ok=True)
    k = Kokoro(str(model / 'model.onnx'), str(model / 'voices.npz'))
    result = []
    for i, item in enumerate(json.load(sys.stdin)):
        pieces = []
        for sentence in re.findall(r'[^.!?]+[.!?]*[”"]?(?:\s|$)|[^.!?]+$', item['text'].replace('Mrs.', 'Mrs').replace('Mr.', 'Mr')):
            if re.search(r'\w', sentence):
                audio, rate = k.create(sounds(k, re.sub(r'\bMrs\b', 'Missis', re.sub(r'\bMr\b', 'Mister', sentence.strip()))), voice=VOICE, speed=SPEED, is_phonemes=True)
                pieces += [audio, np.zeros(int(rate * .18), dtype=np.float32)]
        audio = np.concatenate(pieces)
        audio = audio * (.9 / max(.01, float(np.abs(audio).max())))
        file = folder / f'{i}.wav'
        sf.write(file, audio, rate)
        result.append({'file': str(file), 'ms': round(len(audio) / rate * 1000)})
    json.dump(result, sys.stdout)


if __name__ == '__main__':
    main()
