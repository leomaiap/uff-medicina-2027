#!/usr/bin/env python3
"""
Disparador automático das notificações Web Push (OneSignal) — Edital Unificado Medicina UFF 2027 (CMM nº 1/2026)

Por que existe:
- O código JavaScript no navegador apenas cadastra/descadastra os inscritos no OneSignal.
- O envio das mensagens em cada data do cronograma precisa ser disparado via servidor (OneSignal REST API),
  pois o agendamento manual do painel OneSignal limita-se a 30 dias de antecedência.

Como funciona:
- Executado diariamente às 08:30h (horário de Brasília) pelo GitHub Actions (.github/workflows/onesignal-stage-push.yml).
- Também pode ser acionado manualmente a qualquer momento (ex.: para disparar o aviso de hoje).
- Usa `idempotency_key` determinístico (UUIDv5) por etapa para evitar envios duplicados.
- Inclui automaticamente o botão "Não receber mais avisos" apontando para `?desativar_avisos=1`.

Variáveis de ambiente:
- ONESIGNAL_REST_API_KEY (obrigatória para envio real; configurada em GitHub Secrets)
- ONESIGNAL_APP_ID (opcional; padrão: a28ba601-eed0-44a7-9b3e-a04164758b47)
"""

from __future__ import annotations

import argparse
import datetime as dt
import json
import os
import sys
import urllib.error
import urllib.request
import uuid
from zoneinfo import ZoneInfo

DEFAULT_APP_ID = "a28ba601-eed0-44a7-9b3e-a04164758b47"
SITE_URL = "https://www.medicina.uff.br/editalUnificado/"
EDITAL_URL = "https://editais.uff.br/11855"
PASUFF_URL = "https://app.uff.br/pasuff"
UNSUB_URL = "https://www.medicina.uff.br/editalUnificado/?desativar_avisos=1#cronograma"
ICON_URL = "https://www.medicina.uff.br/editalUnificado/assets/img/icons/icon-192.png"

# Cronograma oficial completo — Item 13 do Edital Unificado CMM nº 1/2026
STAGE_NOTIFICATIONS: list[dict[str, str]] = [
    {
        "id": "2026-12-07-isencao-abertura",
        "date": "2026-12-07",
        "heading": "Medicina UFF 2027 — Isenção da Taxa Aberta",
        "content": "Começa hoje (07/12 a 11/12) o prazo para solicitar isenção da taxa (CadÚnico e servidores UFF).",
        "url": SITE_URL + "#cronograma",
    },
    {
        "id": "2026-12-11-isencao-encerramento",
        "date": "2026-12-11",
        "heading": "Último dia — Isenção da Taxa (Medicina UFF 2027)",
        "content": "Encerra hoje (11/12) o envio do pedido de isenção da taxa para concursos.cmm@id.uff.br.",
        "url": SITE_URL + "#cronograma",
    },
    {
        "id": "2026-12-16-isencao-resultado",
        "date": "2026-12-16",
        "heading": "Hoje sai o Resultado da Isenção — Medicina UFF 2027",
        "content": "Divulgação prevista hoje (16/12, a partir das 17:00h) no Portal de Editais da UFF.",
        "url": EDITAL_URL,
    },
    {
        "id": "2027-01-01-inscricoes-abertura",
        "date": "2027-01-01",
        "heading": "Inscrições Abertas — Medicina UFF 2027 (PASUFF)",
        "content": "Inscrições abertas a partir das 11:00h de hoje até 22/01 (16:00h) exclusivamente no sistema PASUFF.",
        "url": PASUFF_URL,
    },
    {
        "id": "2027-01-21-inscricoes-vespera",
        "date": "2027-01-21",
        "heading": "Falta 1 dia — Inscrições Medicina UFF 2027",
        "content": "As inscrições e o pagamento da taxa (R$ 400,00) no PASUFF encerram amanhã, 22/01, às 16:00h.",
        "url": PASUFF_URL,
    },
    {
        "id": "2027-01-22-inscricoes-encerramento",
        "date": "2027-01-22",
        "heading": "Encerra hoje às 16:00h — Inscrições Medicina UFF 2027",
        "content": "Últimas horas para concluir sua inscrição e pagamento da taxa no PASUFF (até 16:00h).",
        "url": PASUFF_URL,
    },
    {
        "id": "2027-01-26-homologacao",
        "date": "2027-01-26",
        "heading": "Homologação e Locais de Prova — Medicina UFF 2027",
        "content": "Confira hoje (26/01) a homologação das inscrições e as salas de prova em editais.uff.br/11855.",
        "url": EDITAL_URL,
    },
    {
        "id": "2027-01-30-prova-vespera",
        "date": "2027-01-30",
        "heading": "Amanhã é a Prova Escrita — Medicina UFF 2027",
        "content": "Portões abrem às 07:30h e fecham impreterivelmente às 09:00h na FacMed UFF (Rua Ataíde Parreiras, 100).",
        "url": SITE_URL + "#cronograma",
    },
    {
        "id": "2027-01-31-prova-dia",
        "date": "2027-01-31",
        "heading": "Hoje: 1ª Etapa (Prova Escrita) — Medicina UFF 2027",
        "content": "Abertura dos portões às 07:30h e fechamento às 09:00h na FacMed UFF. Boa prova!",
        "url": SITE_URL + "#cronograma",
    },
    {
        "id": "2027-02-04-resultado-fase1",
        "date": "2027-02-04",
        "heading": "Resultado da Prova Escrita — Medicina UFF 2027",
        "content": "Divulgação hoje (04/02) em editais.uff.br/11855. Prazo de recursos hoje e amanhã (05/02).",
        "url": EDITAL_URL,
    },
    {
        "id": "2027-02-05-recurso-fase1-fim",
        "date": "2027-02-05",
        "heading": "Último dia de Recurso da 1ª Etapa — Medicina UFF 2027",
        "content": "Encerra hoje (05/02) o envio de recursos da prova escrita (Anexo VI assinado via GOV.BR).",
        "url": EDITAL_URL,
    },
    {
        "id": "2027-02-12-convocacao-fase2",
        "date": "2027-02-12",
        "heading": "Convocação para a 2ª Etapa — Medicina UFF 2027",
        "content": "Resultado dos recursos e convocação para a Análise Curricular disponíveis hoje (12/02).",
        "url": EDITAL_URL,
    },
    {
        "id": "2027-02-15-fase2-abertura",
        "date": "2027-02-15",
        "heading": "Começa hoje a 2ª Etapa (Entrega de Currículo) — UFF",
        "content": "Entrega presencial de 15/02 a 17/02 (09:00h às 16:00h) na SGPG (6º andar da FacMed UFF).",
        "url": SITE_URL + "#cronograma",
    },
    {
        "id": "2027-02-17-fase2-encerramento",
        "date": "2027-02-17",
        "heading": "Encerra hoje às 16:00h — Entrega de Currículo (2ª Etapa)",
        "content": "Último dia para entrega presencial dos comprovantes na SGPG (6º andar da FacMed UFF), até 16:00h.",
        "url": SITE_URL + "#cronograma",
    },
    {
        "id": "2027-02-25-resultado-fase2",
        "date": "2027-02-25",
        "heading": "Resultado da Análise Curricular — Medicina UFF 2027",
        "content": "Divulgação hoje (25/02) em editais.uff.br/11855. Recursos hoje e amanhã (26/02).",
        "url": EDITAL_URL,
    },
    {
        "id": "2027-02-26-recurso-fase2-fim",
        "date": "2027-02-26",
        "heading": "Último dia de Recurso da 2ª Etapa — Medicina UFF 2027",
        "content": "Encerra hoje (26/02) o prazo para recursos da análise curricular.",
        "url": EDITAL_URL,
    },
    {
        "id": "2027-03-01-resultado-final-matricula",
        "date": "2027-03-01",
        "heading": "Resultado Final e Matrícula — Medicina UFF 2027",
        "content": "Resultado final hoje (01/03, 13:00h) e abertura da pré-matrícula dos classificados até 04/03.",
        "url": EDITAL_URL,
    },
    {
        "id": "2027-03-04-matricula-encerramento",
        "date": "2027-03-04",
        "heading": "Último dia de Matrícula — Medicina UFF 2027",
        "content": "Encerra hoje (04/03) a pré-matrícula dos candidatos classificados no sistema CANDIDATURAPOS.",
        "url": SITE_URL + "#cronograma",
    },
    {
        "id": "2027-03-05-integracao",
        "date": "2027-03-05",
        "heading": "Hoje: Curso de Integração Obrigatório — Medicina UFF 2027",
        "content": "Curso de Integração Acadêmica obrigatório hoje (05/03) na Faculdade de Medicina da UFF.",
        "url": SITE_URL + "#cronograma",
    },
]


def post_onesignal_notification(
    api_key: str,
    app_id: str,
    item: dict[str, str],
    segment: str,
) -> tuple[int, dict]:
    idem_uuid = str(uuid.uuid5(uuid.NAMESPACE_DNS, f"uff-medicina-2027.{item['id']}"))
    payload = {
        "app_id": app_id,
        "target_channel": "push",
        "included_segments": [segment],
        "idempotency_key": idem_uuid,
        "headings": {
            "en": item["heading"],
            "pt": item["heading"],
        },
        "contents": {
            "en": item["content"],
            "pt": item["content"],
        },
        "url": item["url"],
        "chrome_web_icon": ICON_URL,
        "firefox_icon": ICON_URL,
        "web_buttons": [
            {
                "id": "ver-cronograma",
                "text": "Ver detalhes",
                "url": item["url"],
            },
            {
                "id": "desativar-avisos",
                "text": "Não receber mais avisos",
                "url": UNSUB_URL,
            },
        ],
    }

    req = urllib.request.Request(
        "https://api.onesignal.com/notifications",
        data=json.dumps(payload).encode("utf-8"),
        headers={
            "Content-Type": "application/json; charset=utf-8",
            "Accept": "application/json",
            "Authorization": f"Key {api_key}",
        },
        method="POST",
    )
    try:
        with urllib.request.urlopen(req, timeout=25) as resp:
            raw = resp.read().decode("utf-8")
            return resp.status, json.loads(raw) if raw else {}
    except urllib.error.HTTPError as err:
        raw = err.read().decode("utf-8", errors="replace")
        try:
            parsed = json.loads(raw)
        except Exception:
            parsed = {"raw_error": raw}
        return err.code, parsed


def send_item(api_key: str, app_id: str, item: dict[str, str]) -> None:
    # Tenta segmento padrão novo ("Total Subscriptions") e faz fallback para "Subscribed Users" se necessário
    for segment in ("Total Subscriptions", "Subscribed Users"):
        status, data = post_onesignal_notification(api_key, app_id, item, segment)
        errors = data.get("errors") if isinstance(data, dict) else None
        err_text = json.dumps(errors, ensure_ascii=False) if errors else ""
        if status == 200 and not errors:
            notif_id = data.get("id") or "(sem inscritos ativos no segmento)"
            print(f"[OK] Disparo '{item['id']}' enviado ao segmento '{segment}'. OneSignal ID: {notif_id}")
            return
        if "Segment" in err_text or "segment" in err_text or "included_segments" in err_text:
            print(f"[INFO] Segmento '{segment}' não encontrado, tentando próximo...")
            continue
        raise RuntimeError(f"Erro OneSignal HTTP {status} ao enviar '{item['id']}': {data}")

    raise RuntimeError(f"Nenhum segmento padrão aceito pelo OneSignal para '{item['id']}'.")


def main() -> int:
    parser = argparse.ArgumentParser(description="Dispara avisos Web Push do cronograma Medicina UFF 2027.")
    parser.add_argument(
        "--date",
        help="Data alvo no formato YYYY-MM-DD (padrão: data de hoje em America/Sao_Paulo).",
        default="",
    )
    parser.add_argument(
        "--list",
        action="store_true",
        help="Lista todas as 19 notificações configuradas no cronograma e encerra.",
    )
    parser.add_argument(
        "--dry-run",
        action="store_true",
        help="Simula o envio sem chamar a API do OneSignal.",
    )
    args = parser.parse_args()

    if args.list:
        print(f"Total de avisos configurados: {len(STAGE_NOTIFICATIONS)}")
        for it in STAGE_NOTIFICATIONS:
            print(f" - {it['date']} [{it['id']}]: {it['heading']} -> {it['content']}")
        return 0

    tz_br = ZoneInfo("America/Sao_Paulo")
    target_date = args.date.strip() or dt.datetime.now(tz_br).strftime("%Y-%m-%d")

    due = [it for it in STAGE_NOTIFICATIONS if it["date"] == target_date]
    if not due:
        print(f"[SKIP] Nenhuma etapa programada para {target_date}.")
        return 0

    app_id = (os.environ.get("ONESIGNAL_APP_ID") or DEFAULT_APP_ID).strip()
    api_key = (os.environ.get("ONESIGNAL_REST_API_KEY") or "").strip()

    if args.dry_run:
        for it in due:
            print(f"[DRY-RUN] {target_date} -> {it['heading']} | {it['content']} | URL: {it['url']}")
        return 0

    if not api_key:
        print(
            "::warning::ONESIGNAL_REST_API_KEY não configurada nos Secrets do repositório. "
            "Adicione em Settings -> Secrets and variables -> Actions -> New repository secret "
            "(nome: ONESIGNAL_REST_API_KEY) para ativar os disparos automáticos."
        )
        return 0

    for it in due:
        send_item(api_key, app_id, it)

    return 0


if __name__ == "__main__":
    sys.exit(main())
