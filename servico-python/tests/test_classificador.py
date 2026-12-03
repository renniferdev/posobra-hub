from fastapi.testclient import TestClient

from app.classificador import classificar
from app.main import app

cliente = TestClient(app)


def test_infiltracao_e_urgente_e_impermeabilizacao():
    r = classificar("Infiltração na parede do quarto, está alagando")
    assert r["categoria"] == "Impermeabilização"
    assert r["prioridade"] == "urgente"


def test_pintura_e_baixa():
    r = classificar("Pequena mancha de tinta na parede da sala")
    assert r["categoria"] == "Pintura"
    assert r["prioridade"] == "baixa"


def test_sem_palavras_conhecidas_fica_media_sem_categoria():
    r = classificar("Gostaria de falar com alguém")
    assert r == {"categoria": None, "prioridade": "media", "palavras": []}


def test_palavra_precisa_comecar_uma_palavra():
    assert classificar("peluzinho")["categoria"] is None


def test_rota_saude():
    assert cliente.get("/saude").json() == {"status": "ok"}


def test_rota_classificar():
    r = cliente.post("/classificar", json={"descricao": "Vazamento na torneira da cozinha"})
    assert r.status_code == 200
    assert r.json()["categoria"] == "Hidráulica"
    assert r.json()["prioridade"] == "urgente"


def test_rota_rejeita_corpo_invalido():
    assert cliente.post("/classificar", json={}).status_code == 422
