"""Classificação de chamados por palavras-chave (mesma regra v1 do Laravel, em Python).

Fica em uma função pura, sem FastAPI, para ser fácil de testar. A rota só chama esta função.
"""

import re
import unicodedata

# Nome da categoria (igual ao do CategoriaSeeder do Laravel) => trechos que indicam essa categoria.
CATEGORIAS: dict[str, list[str]] = {
    "Hidráulica": ["vazamento", "vazando", "torneira", "pia", "ralo", "cano", "encanamento", "descarga", "vaso sanitario", "chuveiro", "registro", "esgoto", "entupid", "sifao", "caixa d agua", "agua"],
    "Elétrica": ["tomada", "energia", "curto", "disjuntor", "quadro de luz", "fiacao", "fio ", "luz", "lampada", "interruptor", "choque", "faisca", "tomadas"],
    "Impermeabilização": ["infiltra", "umidade", "mofo", "bolor", "goteira", "impermeab", "molhada", "manchas de agua"],
    "Esquadrias": ["porta", "janela", "fechadura", "trinco", "esquadria", "vidro", "persiana", "macaneta", "dobradica", "emperr", "nao fecha", "nao abre"],
    "Fissuras e trincas": ["rachadura", "fissura", "trinca", "rachou", "trincou", "rachad"],
    "Revestimento e piso": ["piso", "azulejo", "ceramica", "revestimento", "rejunte", "porcelanato", "soltando", "solto", "estufado", "quebrado"],
    "Pintura": ["pintura", "tinta", "descascando", "descascad", "mancha", "bolhas", "repintura", "retoque"],
}

# Da mais urgente para a menos urgente. A prioridade final é a MAIOR entre as encontradas.
PRIORIDADES: dict[str, list[str]] = {
    "urgente": ["infiltra", "vazamento", "vazando", "curto", "choque", "faisca", "cheiro de queimado", "alagando", "alagamento", "risco de queda", "desabando", "cheiro de gas"],
    "alta": ["sem energia", "sem luz", "sem agua", "entupid", "esgoto", "rachadura", "trinca", "goteira", "mofo", "trancada", "nao abre", "caindo"],
    "media": ["porta", "janela", "fechadura", "piso", "azulejo", "tomada", "nao fecha", "torneira", "solto", "soltando", "quebrado"],
    "baixa": ["pintura", "mancha", "arranh", "estetic", "retoque", "descascando", "descascad", "riscos na"],
}


def normalizar(texto: str) -> str:
    """Minúsculas, sem acento e sem pontuação: "Infiltração!" vira "infiltracao"."""
    sem_acento = unicodedata.normalize("NFKD", texto).encode("ascii", "ignore").decode("ascii").lower()
    return " " + re.sub(r"[^a-z0-9 ]+", " ", sem_acento).strip() + " "


def _achados(texto: str, trechos: list[str]) -> list[str]:
    # O espaço antes do trecho exige que ele comece uma palavra ("luz" não casa com "peluzinho").
    return [t for t in trechos if " " + t in texto]


def classificar(descricao: str) -> dict[str, object]:
    """Devolve {"categoria": str | None, "prioridade": str, "palavras": list[str]}."""
    texto = normalizar(descricao)
    palavras: list[str] = []

    melhor: str | None = None
    melhor_pontos = 0
    for nome, trechos in CATEGORIAS.items():
        achados = _achados(texto, trechos)
        if len(achados) > melhor_pontos:
            melhor, melhor_pontos, palavras = nome, len(achados), achados

    prioridade = "media"
    for valor in PRIORIDADES:  # ordem: urgente, alta, media, baixa
        achados = _achados(texto, PRIORIDADES[valor])
        if achados:
            prioridade = valor
            palavras = list(dict.fromkeys([*palavras, *achados]))
            break

    return {"categoria": melhor, "prioridade": prioridade, "palavras": [p.strip() for p in palavras]}
