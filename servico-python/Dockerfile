FROM python:3.12-slim

WORKDIR /code

# Copia só o requirements primeiro: o Docker reaproveita essa camada se ele não mudar
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

COPY app ./app

EXPOSE 8000
CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8000"]
