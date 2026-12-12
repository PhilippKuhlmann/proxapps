# Eigene Apps hinzufügen

Jede App im Katalog ist ein Ordner `catalog/<id>/`. Vorlage: `catalog/adguard-home/`.

| Datei | Inhalt |
|---|---|
| `app.yaml` | Name, Beschreibung, Kategorie, `resources` (cores/memory/swap/disk), `parameters`, `ports`, `healthcheck`, `proxy`, `access`, `notes`, optional `updates` |
| `install.sh` | läuft als root per SSH im Container mit `set -euo pipefail`; Parameter kommen als Umgebungsvariablen, dazu `PK95PROXAPPS_IP`, `PK95PROXAPPS_HOSTNAME`, `PK95PROXAPPS_VMID` |
| `update.sh` | optional, für [zentrale Updates](updates.md); bekommt dieselben Variablen |
| `icon.svg` | optionales Icon |

Vor jedem App-Skript läuft `resources/provisioning/base.sh`: apt update/upgrade, curl, jq, Zeitzone.

## Parameter

Typen: `text`, `password`, `number`, `boolean` (Wert `1`/`0`) und `select`.
- `password` mit `generate: true` wird leer gelassen sicher erzeugt.
- In `healthcheck`, `proxy`, `access` und `notes` lassen sich Parameter als `{KEY}` und die IP als
  `{ip}` einsetzen.

## Healthcheck

- `healthcheck.url`: Die App gilt als gesund, sobald die URL mit einem HTTP-Status unter 500 antwortet.
- `healthcheck.tcp`: Für Dienste ohne Web-Oberfläche, z. B. `"{ip}:21116"`. Hier reicht ein offener
  TCP-Port.

## Rückgaben aus `install.sh`

Das Skript kann Werte an ProxApps zurückgeben, je eine Zeile auf der Standardausgabe:

- `PK95PROXAPPS_SECRET:KEY=wert` wird verschlüsselt gespeichert, z. B. ein erzeugtes Admin-Passwort.
- `PK95PROXAPPS_VAR:KEY=wert` wird zu den Parametern des Deployments gespeichert und steht danach als
  `{KEY}` zur Verfügung, z. B. in `access.url`.

Kataloge aus Versionen vor 1.3, die `PROXAPPS_…` lesen oder ausgeben, laufen unverändert weiter.

## Unter PK95 Core

Der Block `proxy` (`url`, `subdomain`, optional `domain_param`) gibt das Ziel für den Reverse Proxy und
den Domain-Vorschlag an. Unter PK95 Core legt Core nach dem Ausrollen den Proxy-Eintrag und die
Überwachung an. Ein Parameter, den `domain_param` nennt, muss optional sein: Core füllt ihn nur, wenn
er leer ist.

## Eigener Katalog im Docker-Container

Statt des mitgelieferten Katalogs kann ein eigener Ordner eingebunden werden:

```yaml
    volumes:
      - ./catalog:/catalog:ro
    environment:
      PK95PROXAPPS_CATALOG: /catalog
```
