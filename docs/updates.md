# Zentrale Updates

Unter **Updates** siehst du alle von PK95 ProxApps verwalteten Container mit:
- installierter und neuester App-Version,
- Anzahl ausstehender Debian-Pakete,
- Ergebnis des letzten Updates.

ProxApps prüft das alle 6 Stunden. Mit **Jetzt prüfen** stößt du die Prüfung sofort an.

## Ablauf pro Container

1. **Prüfen:** Der Container läuft und trägt die ProxApps-Tags.
2. **Snapshot** in Proxmox (`pk95proxapps_upd_<Datum>`), wenn aktiviert.
3. **Debian-Pakete:** `apt dist-upgrade`.
4. **App-Update** über das `update.sh` der App. Einstellungen und Daten bleiben erhalten; bei AdGuard
   Home wird z. B. nur die Binärdatei getauscht.
5. **Funktionsprüfung** über den Healthcheck der App.
6. **Aufräumen:** Ältere ProxApps-Snapshots werden gelöscht. Standard: die 3 neuesten behalten; fremde
   Snapshots bleiben unberührt.

Schlägt ein Schritt fehl, rollt ProxApps automatisch auf den Snapshot zurück (abschaltbar). Jeden noch
vorhandenen Snapshot kannst du beim Deployment mit **Zurückrollen** wiederherstellen.

## Update-Fenster

Optional gibt es ein **Update-Fenster**, z. B. täglich um 03:30. Darin prüft ProxApps alle Container
und aktualisiert die mit ausstehenden Updates.

Für Snapshots braucht der Token zusätzlich `VM.Snapshot` und `VM.Snapshot.Rollback`. Beides ist in der
Rolle aus [Proxmox-Token mit minimalen Rechten](proxmox-token.md) enthalten.

## Updates für eigene Katalog-Apps

Damit eine Katalog-App zentral aktualisiert werden kann, braucht ihre `app.yaml` diesen Block:

```yaml
updates:
  script: update.sh                       # läuft im Container
  installed_version: "<Befehl, der die installierte Version ausgibt>"
  latest_version:
    url: https://…/version.json           # ProxApps liest die neueste Version hier
    json: version                         # Schlüssel im JSON
```

Mehr zum Katalog-Format steht in [Eigene Apps hinzufügen](eigene-apps.md).
