from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from typing import List, Optional
import requests
import json
import PyPDF2
import os

app = FastAPI(title="AI LMS Backend", version="1.0.0")


app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


GROQ_API_KEY = ""  
GROQ_API_URL = ""
GROQ_MODEL = ""  


USE_GROQ = True


OLLAMA_URL = ""
OLLAMA_MODEL = ""


class ChatRequest(BaseModel):
    message: str
    history: Optional[List[dict]] = []

class SummarizeRequest(BaseModel):
    pdf_path: str

class MCQRequest(BaseModel):
    text: str
    num_questions: int = 5


def call_groq(messages: List[dict]) -> str:
    """Call Groq API for fast responses"""
    try:
        headers = {
            "Authorization": f"Bearer {GROQ_API_KEY}",
            "Content-Type": "application/json"
        }
        
        payload = {
            "model": GROQ_MODEL,
            "messages": messages,
            "temperature": 0.7,
            "max_tokens": 2000
        }
        
        response = requests.post(GROQ_API_URL, headers=headers, json=payload, timeout=30)
        response.raise_for_status()
        
        result = response.json()
        return result['choices'][0]['message']['content'].strip()
    
    except requests.exceptions.RequestException as e:
        raise HTTPException(status_code=500, detail=f"Groq API error: {str(e)}")


def call_ollama(prompt: str, system_prompt: str = "") -> str:
    """Call local Ollama as backup"""
    try:
        full_prompt = f"{system_prompt}\n\n{prompt}" if system_prompt else prompt
        
        payload = {
            "model": OLLAMA_MODEL,
            "prompt": full_prompt,
            "stream": False,
            "options": {
                "temperature": 0.7,
                "top_p": 0.9,
            }
        }
        
        response = requests.post(OLLAMA_URL, json=payload, timeout=120)
        response.raise_for_status()
        
        result = response.json()
        return result.get("response", "").strip()
    
    except requests.exceptions.RequestException as e:
        raise HTTPException(status_code=500, detail=f"Ollama API error: {str(e)}")


def call_ai(messages: List[dict] = None, prompt: str = None, system_prompt: str = "") -> str:
    """
    Smart AI caller - uses Groq by default, falls back to Ollama
    """
    if USE_GROQ:
        try:
           
            if messages:
                return call_groq(messages)
            else:
                
                msgs = []
                if system_prompt:
                    msgs.append({"role": "system", "content": system_prompt})
                msgs.append({"role": "user", "content": prompt})
                return call_groq(msgs)
        except:
            
            print("⚠️ Groq failed, using Ollama as backup...")
            return call_ollama(prompt, system_prompt)
    else:
        
        return call_ollama(prompt, system_prompt)



@app.get("/")
def read_root():
    return {
        "message": "AI LMS Backend Server",
        "version": "2.0.0",
        "ai_provider": "Groq API" if USE_GROQ else "Ollama Local",
        "model": GROQ_MODEL if USE_GROQ else OLLAMA_MODEL,
        "status": "running"
    }

@app.get("/health")
def health_check():
    """Check AI service availability"""
    try:
        if USE_GROQ:
            
            test_msg = [{"role": "user", "content": "test"}]
            call_groq(test_msg)
            return {
                "status": "healthy",
                "ai_provider": "Groq API",
                "model": GROQ_MODEL
            }
        else:
            
            requests.get("http://localhost:11434/api/tags", timeout=5)
            return {
                "status": "healthy",
                "ai_provider": "Ollama Local",
                "model": OLLAMA_MODEL
            }
    except:
        return {
            "status": "unhealthy",
            "ai_provider": "disconnected"
        }

@app.post("/api/chatbot")
async def chatbot(request: ChatRequest):
    """AI Chatbot Tutor endpoint"""
    try:
        system_prompt = """You are an intelligent and helpful AI tutor for students. 
Your role is to:
- Answer academic questions clearly and accurately
- Explain complex topics in simple terms
- Provide study tips and learning strategies
- Be encouraging and supportive
- Ask clarifying questions when needed

Keep responses concise (2-3 paragraphs max) and student-friendly."""

        
        messages = []
        messages.append({"role": "system", "content": system_prompt})
        
        
        if request.history:
            for msg in request.history[-5:]:  
                role = msg.get('role', 'user')
                content = msg.get('content', '')
                messages.append({"role": role, "content": content})
        
        
        messages.append({"role": "user", "content": request.message})
        
        
        response = call_ai(messages=messages)
        
        return {
            "success": True,
            "response": response,
            "model": GROQ_MODEL if USE_GROQ else OLLAMA_MODEL,
            "provider": "Groq" if USE_GROQ else "Ollama"
        }
    
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@app.post("/api/summarize")
async def summarize_pdf(request: SummarizeRequest):
    """PDF Summarizer endpoint"""
    try:
        
        pdf_text = ""
        try:
            with open(request.pdf_path, 'rb') as file:
                pdf_reader = PyPDF2.PdfReader(file)
                for page in pdf_reader.pages:
                    pdf_text += page.extract_text()
        except Exception as e:
            raise HTTPException(status_code=400, detail=f"Error reading PDF: {str(e)}")
        
        
        if len(pdf_text) > 4000:
            pdf_text = pdf_text[:4000] + "..."
        
        system_prompt = """You are an expert at summarizing academic documents. 
Create a clear, structured summary with:
1. Main topics covered
2. Key points (bullet points)
3. Important concepts
4. Conclusion

Be concise but comprehensive."""

        messages = [
            {"role": "system", "content": system_prompt},
            {"role": "user", "content": f"Please summarize this document:\n\n{pdf_text}"}
        ]
        
        summary = call_ai(messages=messages)
        
        return {
            "success": True,
            "summary": summary,
            "pages": len(pdf_text) // 500,
            "model": GROQ_MODEL if USE_GROQ else OLLAMA_MODEL,
            "provider": "Groq" if USE_GROQ else "Ollama"
        }
    
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@app.post("/api/generate-mcq")
async def generate_mcq(request: MCQRequest):
    """MCQ Generator endpoint"""
    try:
        system_prompt = """You are an expert exam question creator. 
Generate multiple choice questions from the given text.

For each question, provide:
1. A clear question
2. Four options (A, B, C, D)
3. The correct answer
4. A brief explanation

Format EXACTLY as:
Question X: [question text]
A) [option A]
B) [option B]
C) [option C]
D) [option D]
Correct Answer: [A/B/C/D]
Explanation: [brief explanation]

---"""

        messages = [
            {"role": "system", "content": system_prompt},
            {"role": "user", "content": f"""Generate {request.num_questions} multiple choice questions from this text:

{request.text[:3000]}

Remember to follow the exact format specified."""}
        ]
        
        response = call_ai(messages=messages)
        
        
        questions = []
        question_blocks = response.split('---')
        
        for block in question_blocks:
            if 'Question' in block and 'Correct Answer' in block:
                lines = block.strip().split('\n')
                question_data = {
                    'question': '',
                    'options': [],
                    'correct_answer': '',
                    'explanation': ''
                }
                
                for line in lines:
                    line = line.strip()
                    if line.startswith('Question'):
                        question_data['question'] = line.split(':', 1)[1].strip()
                    elif line.startswith(('A)', 'B)', 'C)', 'D)')):
                        question_data['options'].append(line)
                    elif line.startswith('Correct Answer:'):
                        question_data['correct_answer'] = line.split(':')[1].strip()
                    elif line.startswith('Explanation:'):
                        question_data['explanation'] = line.split(':')[1].strip()
                
                if question_data['question'] and len(question_data['options']) == 4:
                    questions.append(question_data)
        
        return {
            "success": True,
            "questions": questions,
            "count": len(questions),
            "model": GROQ_MODEL if USE_GROQ else OLLAMA_MODEL,
            "provider": "Groq" if USE_GROQ else "Ollama"
        }
    
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

if __name__ == "__main__":
    import uvicorn
    provider = "Groq API" if USE_GROQ else "Ollama Local"
    model = GROQ_MODEL if USE_GROQ else OLLAMA_MODEL
    
    print(f"🚀 Starting AI LMS Backend Server")
    print(f"🤖 AI Provider: {provider}")
    print(f"📦 Model: {model}")
    print(f"📡 Server: http://localhost:8001")
    print(f"📚 Docs: http://localhost:8001/docs")
    
    uvicorn.run(app, host="0.0.0.0", port=8001)