from fastapi import FastAPI

app = FastAPI(title="PósObra Hub - Serviço de Dados e IA")


@app.get("/saude")
def saude() -> dict[str, str]:
    """Verificação de funcionamento do serviço."""
    return {"status": "ok"}
