import ctypes as C
import json
import os
import pathlib
import sys

root = pathlib.Path(sys.argv[1])
audio = sys.stdin.buffer.read(384001)
if len(audio) < 8000 or len(audio) > 384000 or len(audio) % 2:
    raise ValueError("AUDIO_INVALIDO")

native = root / "runtime" / "vosk"
with os.add_dll_directory(str(native)):
    lib = C.CDLL(str(native / "libvosk.dll"))
    P, S, I = C.c_void_p, C.c_char_p, C.c_int

    def bind(name, args, result):
        f = getattr(lib, name)
        f.argtypes, f.restype = args, result
        return f

    bind("vosk_set_log_level", [I], None)(-1)
    model = bind("vosk_model_new", [S], P)(
        str(root / "models" / "vosk-model-small-es-0.42").encode()
    )
    if not model:
        raise RuntimeError("MODELO_NO_DISPONIBLE")

    try:
        rec = bind("vosk_recognizer_new", [P,C.c_float], P)(model,16000.0)
        if not rec:
            raise RuntimeError("RECONOCEDOR_NO_DISPONIBLE")
        try:
            accept = bind("vosk_recognizer_accept_waveform",[P,S,I],I)
            result = bind("vosk_recognizer_result",[P],S)
            final = bind("vosk_recognizer_final_result",[P],S)
            parts = []
            for i in range(0,len(audio),8000):
                chunk = audio[i:i+8000]
                status = accept(rec,chunk,len(chunk))
                if status < 0:
                    raise RuntimeError("INFERENCIA_FALLIDA")
                if status == 1:
                    parts.append(json.loads(result(rec)).get("text",""))
            parts.append(json.loads(final(rec)).get("text",""))
            print(json.dumps({"texto":" ".join(x for x in parts if x)}))
        finally:
            bind("vosk_recognizer_free",[P],None)(rec)
    finally:
        bind("vosk_model_free",[P],None)(model)