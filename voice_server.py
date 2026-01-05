from flask import Flask, request, jsonify
from flask_cors import CORS
from TTS.api import TTS
import os, base64, torch
import soundfile as sf
import numpy as np
import traceback

app = Flask(__name__)
CORS(app)

# Folders
UPLOAD_FOLDER = "voice_samples"
OUTPUT_FOLDER = "generated_audio"
os.makedirs(UPLOAD_FOLDER, exist_ok=True)
os.makedirs(OUTPUT_FOLDER, exist_ok=True)

# Global vars
tts_model = None
voice_sample_path = None

# -------------------- Health Check --------------------
@app.route("/health")
def health():
    return jsonify({"status": True, "message": "Server chal raha hai!"})

# -------------------- Upload Voice --------------------
@app.route("/upload_voice", methods=["POST"])
def upload_voice():
    global voice_sample_path
    try:
        if "audio" not in request.files:
            return jsonify({"success": False, "error": "No audio uploaded"}), 400

        file = request.files["audio"]
        ext = os.path.splitext(file.filename)[1]
        path = os.path.join(UPLOAD_FOLDER, "voice_sample" + ext)
        file.save(path)
        voice_sample_path = path
        print(f"✅ Voice uploaded: {voice_sample_path}")
        return jsonify({"success": True, "message": "Voice uploaded!", "path": path})

    except Exception as e:
        traceback.print_exc()
        return jsonify({"success": False, "error": str(e)}), 500

# -------------------- Train Model --------------------
@app.route("/train_model", methods=["POST"])
def train_model():
    global tts_model
    try:
        if not voice_sample_path or not os.path.exists(voice_sample_path):
            return jsonify({"success": False, "error": "Upload voice first"}), 400

        device = "cuda" if torch.cuda.is_available() else "cpu"
        print(f"🖥️ Using device: {device}")

        tts_model = TTS(
            model_name="tts_models/multilingual/multi-dataset/xtts_v2",
            progress_bar=True,
            gpu=torch.cuda.is_available()
        )

        if hasattr(tts_model, "to"):
            tts_model = tts_model.to(device)

        print("✅ Model loaded successfully!")
        return jsonify({"success": True, "message": "Model ready!"})

    except Exception as e:
        traceback.print_exc()
        return jsonify({"success": False, "error": str(e)}), 500

# -------------------- Generate Audio --------------------
@app.route("/generate", methods=["POST"])
def generate_audio():
    try:
        global tts_model
        if tts_model is None:
            return jsonify({"success": False, "error": "Train model first"}), 400
        if not voice_sample_path or not os.path.exists(voice_sample_path):
            return jsonify({"success": False, "error": "Upload voice first"}), 400

        text = request.json.get("text", "").strip()
        if not text:
            return jsonify({"success": False, "error": "Text empty"}), 400

        output_file = os.path.join(OUTPUT_FOLDER, "output.wav")

        print(f"🎵 Generating audio for text: {text[:100]}...")

        # TTS with speaker_wav only (no speaker_idx or sample_rate)
        tts_model.tts_to_file(
            text=text,
            file_path=output_file,
            speaker_wav=voice_sample_path,
            language="en"
        )

        # Normalize audio for better quality
        data, sr = sf.read(output_file)
        data = data / np.max(np.abs(data))  # normalize between -1 and 1
        sf.write(output_file, data, sr)

        # Convert to Base64
        with open(output_file, "rb") as f:
            audio_base64 = base64.b64encode(f.read()).decode("utf-8")

        print("✅ Audio generated successfully!")
        return jsonify({"success": True, "audio": audio_base64, "message": "Audio generated!"})

    except Exception as e:
        traceback.print_exc()
        return jsonify({"success": False, "error": str(e), "message": "Audio generate nahi ho saki."}), 500

# -------------------- Reset --------------------
@app.route("/reset", methods=["POST"])
def reset():
    global tts_model, voice_sample_path
    tts_model = None
    voice_sample_path = None
    return jsonify({"success": True, "message": "System reset ho gaya. Naye se start karein."})

# -------------------- Run Server --------------------
if __name__ == "__main__":
    print("="*50)
    print("🎤 AI Voice Cloning Server running at http://localhost:5000")
    print("="*50)
    app.run(host="0.0.0.0", port=5000, debug=True, threaded=True, use_reloader=False)
