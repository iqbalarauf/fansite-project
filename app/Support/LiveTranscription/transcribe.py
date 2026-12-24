#!/usr/bin/env python3
"""Transkripsi audio/video live ke teks menggunakan faster-whisper.

Library: faster-whisper (model Whisper multilingual, mendukung bahasa Indonesia).
Instalasi: pip install faster-whisper
"""

import argparse
import json
import sys


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Transcribe media file with faster-whisper")
    parser.add_argument("--audio", required=True, help="Path to audio/video file")
    parser.add_argument("--model", default="small", help="Whisper model name or path")
    parser.add_argument("--language", default="id", help="Language code, e.g. id for Indonesian")
    parser.add_argument("--device", default="cpu", help="cpu or cuda")
    parser.add_argument("--compute-type", default="int8", help="Model compute type")
    return parser.parse_args()


def main() -> int:
    args = parse_args()

    try:
        from faster_whisper import WhisperModel
    except ImportError:
        print(
            "Library faster-whisper belum terpasang. Jalankan: pip install faster-whisper",
            file=sys.stderr,
        )
        return 2

    try:
        model = WhisperModel(args.model, device=args.device, compute_type=args.compute_type)
        segments_iter, info = model.transcribe(
            args.audio,
            language=args.language or None,
            beam_size=5,
            vad_filter=True,
        )

        segments = []
        texts = []

        for segment in segments_iter:
            text = (segment.text or "").strip()
            if not text:
                continue
            segments.append({
                "start": round(float(segment.start), 3),
                "end": round(float(segment.end), 3),
                "text": text,
            })
            texts.append(text)

        payload = {
            "language": getattr(info, "language", args.language) or args.language,
            "language_probability": getattr(info, "language_probability", None),
            "text": " ".join(texts).strip(),
            "segments": segments,
        }

        if hasattr(sys.stdout, "reconfigure"):
            sys.stdout.reconfigure(encoding="utf-8")

        print(json.dumps(payload, ensure_ascii=False))
        return 0
    except Exception as exc:  # noqa: BLE001
        print(f"Transkripsi gagal: {exc}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
