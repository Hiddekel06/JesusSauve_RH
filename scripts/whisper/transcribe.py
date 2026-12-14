"""Transcription locale d'un fichier audio avec faster-whisper.

Appelé par Laravel (App\\Services\\Testimonies\\Transcription\\WhisperLocalTranscriber).
Écrit sur la sortie standard une seule ligne JSON :
    {"text": "...", "language": "fr", "duration": 83.4}

Usage manuel (test) :
    python scripts/whisper/transcribe.py --input chemin/vers/audio.opus --model small --language fr
"""

import argparse
import json
import sys


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--input", required=True)
    parser.add_argument("--model", default="small")
    parser.add_argument("--language", default=None)
    parser.add_argument("--device", default="cpu")
    parser.add_argument("--compute-type", default="int8")
    args = parser.parse_args()

    try:
        from faster_whisper import WhisperModel
    except ImportError:
        print("faster-whisper n'est pas installé : pip install -r scripts/whisper/requirements.txt", file=sys.stderr)
        return 2

    # Le modèle est téléchargé une seule fois (cache Hugging Face), puis utilisé hors ligne.
    model = WhisperModel(args.model, device=args.device, compute_type=args.compute_type)
    segments, info = model.transcribe(
        args.input,
        language=args.language or None,
        vad_filter=True,  # ignore les silences
        beam_size=5,
    )
    text = " ".join(segment.text.strip() for segment in segments).strip()

    print(json.dumps({"text": text, "language": info.language, "duration": info.duration}, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    sys.exit(main())
