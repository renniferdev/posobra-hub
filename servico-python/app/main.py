from fastapi import FastAPI
from pydantic import BaseModel, Field

from app.classificador import classificar

app = FastAPI(title="PósObra Hub - Serviço de Dados e IA")


class PedidoClassificacao(BaseModel):
    descricao: str = Field(max_length=2000)


@app.get("/saude")
def saude() -> dict[str, str]:
    """Verificação de funcionamento do serviço (usada pelo healthcheck do Docker e do Render)."""
    return {"status": "ok"}


@app.post("/classificar")
def rota_classificar(pedido: PedidoClassificacao) -> dict[str, object]:
    """Sugere categoria e prioridade para a descrição de um chamado."""
    return classificar(pedido.descricao)
