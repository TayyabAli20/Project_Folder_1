<!DOCTYPE html>
<html lang="ur">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Voice Cloning - Coqui TTS</title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:linear-gradient(135deg,#667eea,#764ba2);min-height:100vh;padding:20px;}
        .container{max-width:800px;margin:0 auto;background:white;border-radius:20px;padding:40px;box-shadow:0 20px 60px rgba(0,0,0,0.3);}
        h1{text-align:center;color:#667eea;margin-bottom:10px;font-size:32px;}
        .subtitle{text-align:center;color:#666;margin-bottom:30px;}
        .status-bar{background:#f8f9fa;padding:15px;border-radius:10px;margin-bottom:30px;border-left:4px solid #667eea;}
        .status-indicator{display:flex;align-items:center;gap:10px;}
        .status-dot{width:12px;height:12px;border-radius:50%;background:#dc3545;}
        .status-dot.active{background:#28a745;animation:pulse 2s infinite;}
        @keyframes pulse{0%,100%{opacity:1}50%{opacity:0.5}}
        .step{background:#f8f9fa;padding:25px;border-radius:15px;margin-bottom:20px;}
        .step-header{display:flex;align-items:center;gap:15px;margin-bottom:15px;}
        .step-number{width:40px;height:40px;background:#667eea;color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:18px;}
        .step-title{font-size:20px;font-weight:600;color:#333;}
        .instruction{background:#fff3cd;padding:15px;border-radius:10px;margin-bottom:15px;border-left:4px solid #ffc107;font-size:14px;color:#856404;}
        .recording-area{background:white;padding:20px;border-radius:10px;border:2px dashed #667eea;text-align:center;}
        textarea{width:100%;padding:15px;border:2px solid #e0e0e0;border-radius:10px;font-size:16px;resize:vertical;min-height:120px;margin-bottom:15px;}
        textarea:focus{outline:none;border-color:#667eea;}
        button{padding:12px 30px;border:none;border-radius:10px;font-size:16px;font-weight:600;cursor:pointer;transition:all 0.3s;}
        .primary-btn{background:linear-gradient(135deg,#667eea,#764ba2);color:white;}
        .primary-btn:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 5px 20px rgba(102,126,234,0.4);}
        .secondary-btn{background:#6c757d;color:white;margin-left:10px;}
        .danger-btn{background:#f44336;color:white;}
        button:disabled{background:#ccc !important;cursor:not-allowed !important;transform:none !important;}
        .loading{display:inline-block;width:20px;height:20px;border:3px solid #f3f3f3;border-top:3px solid #667eea;border-radius:50%;animation:spin 1s linear infinite;margin-right:10px;}
        @keyframes spin{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}
        .alert{padding:15px;border-radius:10px;margin-top:15px;font-weight:600;display:none;}
        .alert.success{background:#d4edda;color:#155724;border:1px solid #c3e6cb;display:block;}
        .alert.error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;display:block;}
        .alert.info{background:#d1ecf1;color:#0c5460;border:1px solid #bee5eb;display:block;}
        audio{width:100%;margin-top:15px;}
        .file-upload{position:relative;display:inline-block;}
        .file-upload input[type="file"]{position:absolute;opacity:0;width:100%;height:100%;cursor:pointer;left:0;top:0;z-index:2;}
        .progress-bar{width:100%;height:30px;background:#e0e0e0;border-radius:15px;overflow:hidden;margin:15px 0;display:none;}
        .progress-fill{height:100%;background:linear-gradient(90deg,#667eea,#764ba2);transition:width 0.3s;display:flex;align-items:center;justify-content:center;color:white;font-weight:600;}
        .file-name{margin-top:10px;color:#667eea;font-weight:600;font-size:14px;}
    </style>
</head>
<body>
<div class="container">
    <h1>🎙️ AI Voice Cloning</h1>
    <p class="subtitle">Powered by Coqui TTS</p>

    <div class="status-bar">
        <div class="status-indicator">
            <div class="status-dot" id="server-status"></div>
            <span id="server-text">Python server check ho raha hai...</span>
        </div>
    </div>

    <!-- Step 1: Upload -->
    <div class="step">
        <div class="step-header">
            <div class="step-number">1</div>
            <div class="step-title">Apni Voice Upload Karein</div>
        </div>
        <div class="instruction">📌 Minimum 10-30 sec ki clear recording upload karein.</div>
        <div class="recording-area">
            <div class="file-upload">
                <button class="primary-btn" id="upload-btn">📁 Voice Sample Select Karein</button>
                <input type="file" id="voice-file" accept="audio/*">
            </div>
            <div class="file-name" id="file-name"></div>
            <div class="progress-bar" id="upload-progress"><div class="progress-fill" id="upload-fill">0%</div></div>
            <div id="upload-alert" class="alert"></div>
            <audio id="voice-preview" controls style="display:none;"></audio>
        </div>
    </div>

    <!-- Step 2: Train -->
    <div class="step">
        <div class="step-header">
            <div class="step-number">2</div>
            <div class="step-title">Model Train Karein</div>
        </div>
        <div class="instruction">⚙️ Voice upload hone ke baad model train karein. 1-2 min lag sakta hai.</div>
        <button class="primary-btn" id="train-btn" disabled>🧠 Model Train Karein</button>
        <div id="train-alert" class="alert"></div>
    </div>

    <!-- Step 3: Generate -->
    <div class="step">
        <div class="step-header">
            <div class="step-number">3</div>
            <div class="step-title">Text Se Audio Generate Karein</div>
        </div>
        <textarea id="generate-text">Assalam-o-Alaikum! Mera naam hai aur main aap se baat kar raha hoon.</textarea>
        <button class="primary-btn" id="generate-btn" disabled>🎵 Audio Generate Karein</button>
        <div class="progress-bar" id="generate-progress"><div class="progress-fill" id="generate-fill">Processing...</div></div>
        <div id="generate-alert" class="alert"></div>
        <audio id="generated-audio" controls style="display:none;"></audio>
    </div>
</div>

<script>
const API_URL = "http://localhost:5000";
let isServerOnline=false,isVoiceUploaded=false,isModelTrained=false;

// Server check
async function checkServer(){
    try{
        const res=await fetch(`${API_URL}/health`);
        const data=await res.json();
        if(data.status){
            isServerOnline=true;
            document.getElementById("server-status").classList.add("active");
            document.getElementById("server-text").textContent="✅ Python server chal raha hai!";
        }
    }catch(e){
        isServerOnline=false;
        document.getElementById("server-status").classList.remove("active");
        document.getElementById("server-text").textContent="❌ Server band hai! Terminal mein 'python voice_server.py' run karein.";
    }
}
checkServer();
setInterval(checkServer,5000);

// Upload
document.getElementById("upload-btn").addEventListener("click",()=>document.getElementById("voice-file").click());
document.getElementById("voice-file").addEventListener("change",async(e)=>{
    const file=e.target.files[0];
    if(!file)return;
    document.getElementById("file-name").textContent=`Selected: ${file.name}`;
    if(!isServerOnline){showAlert("upload-alert","Server start karein!","error");return;}
    const fd=new FormData(); fd.append("audio",file);
    showProgress("upload-progress","upload-fill",0); showAlert("upload-alert","Uploading...","info");
    try{
        const res=await fetch(`${API_URL}/upload_voice`,{method:"POST",body:fd});
        const data=await res.json();
        if(data.success){isVoiceUploaded=true;showProgress("upload-progress","upload-fill",100);showAlert("upload-alert",data.message,"success");
            const preview=document.getElementById("voice-preview"); preview.src=URL.createObjectURL(file); preview.style.display="block";
            document.getElementById("train-btn").disabled=false;
        }else showAlert("upload-alert",data.error||"Upload failed!","error");
    }catch(err){showAlert("upload-alert","Upload error: "+err.message,"error");}
});

// Train
document.getElementById("train-btn").addEventListener("click",async function(){
    if(!isVoiceUploaded){showAlert("train-alert","Pehle voice upload karein!","error");return;}
    this.disabled=true; this.innerHTML='<span class="loading"></span> Model load ho raha hai...';
    showAlert("train-alert","Model load ho raha hai...","info");
    try{
        const res=await fetch(`${API_URL}/train_model`,{method:"POST"});
        const data=await res.json();
        if(data.success){isModelTrained=true;showAlert("train-alert",data.message,"success");this.innerHTML="✅ Model Ready!";document.getElementById("generate-btn").disabled=false;}
        else{showAlert("train-alert",data.error||data.message,"error"); this.disabled=false; this.innerHTML='🧠 Model Train Karein';}
    }catch(err){showAlert("train-alert","Server error: "+err.message,"error"); this.disabled=false; this.innerHTML='🧠 Model Train Karein';}
});

// Generate
document.getElementById("generate-btn").addEventListener("click",async function(){
    const text=document.getElementById("generate-text").value.trim();
    if(!text){showAlert("generate-alert","Text type karein!","error");return;}
    if(!isModelTrained){showAlert("generate-alert","Pehle model train karein!","error");return;}
    this.disabled=true; this.innerHTML='<span class="loading"></span> Generating...';
    const progressBar=document.getElementById("generate-progress"); const progressFill=document.getElementById("generate-fill");
    progressBar.style.display="block"; progressFill.style.width="50%"; progressFill.textContent="Processing...";
    try{
        const res=await fetch(`${API_URL}/generate`,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({text})});
        const data=await res.json();
        if(data.success){
            progressFill.style.width="100%"; progressFill.textContent="Complete!";
            const audio=document.getElementById("generated-audio"); audio.src="data:audio/wav;base64,"+data.audio; audio.style.display="block"; audio.play();
            showAlert("generate-alert","✅ Audio ready!","success");
        }else showAlert("generate-alert",data.error||data.message,"error");
    }catch(err){showAlert("generate-alert","Error: "+err.message,"error");}
    this.disabled=false; this.innerHTML='🎵 Audio Generate Karein'; setTimeout(()=>{progressBar.style.display="none"},2000);
});

function showAlert(id,msg,type){const a=document.getElementById(id);a.textContent=msg;a.className=`alert ${type}`;}
function showProgress(barId,fillId,percent){const b=document.getElementById(barId);const f=document.getElementById(fillId);b.style.display="block";f.style.width=percent+"%";f.textContent=percent+"%";}
</script>
</body>
</html>
