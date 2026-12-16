import os
import json
from typing import List, Optional
from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from openai import OpenAI
import httpx
from datetime import datetime
from dotenv import load_dotenv

# Cargar variables de entorno
load_dotenv()

app = FastAPI(title="Restaurante Inteligente Orchestrator")

# --- CONFIGURACIÓN DE CORS ---
# Esto permite que tu frontend (React) se comunique con este script sin bloqueos
app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://localhost:5173", "http://127.0.0.1:5173"], 
    allow_credentials=False,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Configuración de Clientes
OPENAI_API_KEY = os.getenv("OPENAI_API_KEY")
SYMFONY_API_URL = os.getenv("SYMFONY_API_URL", "http://backend/api")

client = OpenAI(api_key=OPENAI_API_KEY) if OPENAI_API_KEY else None

# Esquema de datos para la petición desde React
class ChatRequest(BaseModel):
    message: str
    history: Optional[List[dict]] = []

# --- HERRAMIENTAS (TOOLS) PARA OPENAI ---
# Aquí le decimos a la IA qué funciones "sabe" ejecutar
# Mapeo de nombres de categoría a IDs de base de datos
CATEGORY_MAP = {
    "entrantes": 1,
    "hamburguesas": 2,
    "carnes": 2,
    "postres": 3,
    "bebidas": 4,
}

# --- HERRAMIENTAS (TOOLS) PARA OPENAI ---
# Aquí le decimos a la IA qué funciones "sabe" ejecutar
tools = [
    {
        "type": "function",
        "function": {
            "name": "consultar_menu",
            "description": "Obtiene la lista de platos del restaurante. DEBES USARLA siempre que el usuario pregunte por comida, hamburguesas o menú.",
            "parameters": {
                "type": "object",
                "properties": {
                    "categoria": {
                        "type": "string", 
                        "enum": ["entrantes", "hamburguesas", "carnes", "postres", "bebidas"],
                        "description": "La categoría de comida que busca el usuario."
                    }
                }
            }
        }
    },
    {
        "type": "function",
        "function": {
            "name": "crear_reserva",
            "description": "Registra una nueva reserva en el sistema. Debe tener todos los datos: nombre, email, fecha, hora y número de personas.",
            "parameters": {
                "type": "object",
                "properties": {
                    "nombre": {"type": "string", "description": "Nombre completo del cliente"},
                    "email": {"type": "string", "description": "Dirección de correo electrónico para contacto"},
                    "telefono": {"type": "string", "description": "Número de teléfono del cliente para aviso"},
                    "fecha": {"type": "string", "description": "Fecha en formato YYYY-MM-DD"},
                    "hora": {"type": "string", "description": "Hora en formato HH:MM"},
                    "numero_personas": {"type": "integer", "description": "Número de comensales"},
                    "zona": {
                        "type": "string", 
                        "description": "Zona preferida del restaurante",
                        "enum": ["SALA", "Terraza", "Barra", "Privado"]
                    }
                },
                "required": ["nombre", "email", "telefono", "fecha", "hora", "numero_personas"]
            }
        }
    }
]

# --- FUNCIONES DE COMUNICACIÓN CON SYMFONY ---

async def call_symfony_api(endpoint: str, method: str = "GET", data: dict = None):
    """Comunicación directa con el backend de Symfony dentro de la red Docker."""
    async with httpx.AsyncClient(timeout=30.0) as ac:
        # Si es consulta de menú, mapeamos la categoría a ID
        if endpoint == "platos" and data and "categoria" in data:
            cat_name = data["categoria"].lower()
            data["categoria"] = CATEGORY_MAP.get(cat_name, data["categoria"])

        url = f"{SYMFONY_API_URL}/{endpoint}"
        try:
            print(f"Llamada al backend: {method} {endpoint}")
            if method == "POST":
                response = await ac.post(url, json=data)
            else:
                response = await ac.get(url, params=data)
            
            print(f"Respuesta Symfony status: {response.status_code}")
            response.raise_for_status()
            return response.json()
        except Exception as e:
            err_msg = f"Error conectando con Symfony: {repr(e)}"
            print(err_msg)
            return {"error": err_msg}


# --- ENDPOINT PRINCIPAL ---

@app.post("/chat")
async def handle_chat(request: ChatRequest):
    # Obtener fecha y hora actual para el contexto
    ahora = datetime.now()
    fecha_hoy = ahora.strftime("%Y-%m-%d")
    dias_es = {
        "Monday": "Lunes", "Tuesday": "Martes", "Wednesday": "Miércoles",
        "Thursday": "Jueves", "Friday": "Viernes", "Saturday": "Sábado", "Sunday": "Domingo"
    }
    dia_semana_es = dias_es.get(ahora.strftime("%A"), ahora.strftime("%A"))

    system_prompt = (
        "Eres un asistente de consulta de carta de un restaurante ficticio. "
        "Usa consultar_menu para consultar platos. No inventes disponibilidad ni alérgenos. "
        "No solicites datos personales ni confirmes reservas o pedidos; dirige al formulario web. "
        f"Fecha de referencia: {dia_semana_es}, {fecha_hoy}. "
        "Horario de demostración: martes a domingo de 12:00 a 00:00; cocina hasta las 23:30."
    )
    openai_messages = [{"role": "system", "content": system_prompt}]
    
    if request.history:
        # Mapeamos los roles del frontend ('bot' -> 'assistant')
        for msg in request.history:
            role = "assistant" if msg["role"] == "bot" else "user"
            openai_messages.append({"role": role, "content": msg["content"]})

    # SIEMPRE añadimos el último mensaje del usuario para que la IA lo procese
    openai_messages.append({"role": "system", "content": "Modo portfolio: solo consultas de menú. No realices reservas; dirige al formulario web. No solicites datos personales."})
    openai_messages.append({"role": "user", "content": request.message})

    try:
        if not OPENAI_API_KEY or OPENAI_API_KEY.strip() == "":
            return {"reply": "❌ Configuración incompleta: Falta la OpenAI API Key en el servidor. Por favor, añádela al archivo .env."}

        # 2. Llamada inicial a OpenAI para detectar intención
        response = client.chat.completions.create(
            model="gpt-4o-mini",
            messages=openai_messages,
            tools=[t for t in tools if t["function"]["name"] != "crear_reserva"],
            tool_choice="auto",
            temperature=0
        )

        response_message = response.choices[0].message
        tool_calls = response_message.tool_calls

        # 3. Si la IA decide usar una función (ej. consultar menú)
        if tool_calls:
            openai_messages.append(response_message)
            
            for tool_call in tool_calls:
                function_name = tool_call.function.name
                function_args = json.loads(tool_call.function.arguments)

                if function_name == "consultar_menu":
                    api_result = await call_symfony_api("platos", "GET", function_args)
                else:
                    api_result = {"error": "Acción no disponible; utiliza el formulario web."}

                # Añadimos el resultado de Symfony al historial para que la IA lo procese
                openai_messages.append({
                    "tool_call_id": tool_call.id,
                    "role": "tool",
                    "name": function_name,
                    "content": json.dumps(api_result)
                })

            # 4. Segunda llamada a OpenAI
            final_response = client.chat.completions.create(
                model="gpt-4o-mini",
                messages=openai_messages,
                temperature=0
            )
            return {"reply": final_response.choices[0].message.content}

        # Si no hubo llamada a función, devolvemos la respuesta directa de la IA
        return {"reply": response_message.content}

    except Exception as e:
        error_str = str(e)
        if "insufficient_quota" in error_str:
            return {"reply": "⚠️ Lo siento, parece que el servicio de IA ha agotado su cuota mensual. Por favor, revisa tu cuenta de OpenAI 💳."}
        elif "invalid_api_key" in error_str:
            return {"reply": "🔑 La clave de API configurada no es válida. Por favor, verifícala en el archivo .env."}
        
        print(f"ERROR CHATBOT: {error_str}")
        raise HTTPException(status_code=500, detail=f"Error en el asistente: {error_str}")

if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=5000)