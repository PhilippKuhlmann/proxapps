# Proxmox-Token mit minimalen Rechten

Diese Variante beschränkt alle Schreibrechte auf einen eigenen Pool. Bestehende Gäste kann PK95 ProxApps
dann technisch nicht verändern. Auf einem Proxmox-Host als root ausführen:

```bash
pvesh create /pools --poolid pk95proxapps --comment "Von PK95 ProxApps ausgerollte Container"
pveum role add PK95ProxAppsRead    --privs "VM.Audit,Datastore.Audit,Sys.Audit,SDN.Audit,Pool.Audit"
pveum role add PK95ProxAppsDeploy  --privs "VM.Allocate,VM.Audit,VM.Config.CPU,VM.Config.Memory,VM.Config.Disk,VM.Config.Network,VM.Config.Options,VM.PowerMgmt,VM.Snapshot,VM.Snapshot.Rollback,Pool.Audit"
pveum role add PK95ProxAppsStorage --privs "Datastore.AllocateSpace,Datastore.AllocateTemplate,Datastore.Audit"
pveum user add pk95proxapps@pve --comment "PK95 ProxApps"
pveum user token add pk95proxapps@pve deploy --privsep 1      # Secret wird nur einmal angezeigt
for t in "--users pk95proxapps@pve" "--tokens pk95proxapps@pve!deploy"; do
  pveum acl modify /                      --roles PK95ProxAppsRead    $t
  pveum acl modify /pool/pk95proxapps     --roles PK95ProxAppsDeploy  $t
  pveum acl modify /storage/local         --roles PK95ProxAppsStorage $t   # Vorlagen-Speicher
  pveum acl modify /storage/local-zfs     --roles PK95ProxAppsStorage $t   # Container-Speicher
  pveum acl modify /sdn/zones/localnetwork --roles PVESDNUser     $t   # Bridges/VLANs
done
```

Passe die Speichernamen (`local`, `local-zfs`) an deinen Host an.

Danach unter **Proxmox-Verbindungen → Neu** eintragen:

| Feld | Wert (Beispiel) |
|---|---|
| Name | frei wählbar, z. B. `Proxmox-Cluster` |
| Adresse | `https://192.0.2.2:8006` |
| Token-ID | `pk95proxapps@pve!deploy` |
| Token-Secret | das Secret aus `pveum user token add` |
| Ressourcenpool (optional) | `pk95proxapps` |
| TLS-Zertifikat | **Fingerabdruck festpinnen** (selbstsigniertes Zertifikat) oder **CA-Prüfung** |

Beim Festpinnen holt **Fingerabdruck abrufen** den SHA-256-Fingerabdruck. Vergleiche ihn mit dem in der
Proxmox-Oberfläche (Node → System → Zertifikate) und übernimm ihn mit **Übernehmen**. Mit **Prüfen & anlegen** testet
ProxApps den Token und speichert die Verbindung.

## Hinweise

- **Tags:** Proxmox prüft Tag-Rechte nur am Pfad `/vms/<id>`. ProxApps setzt die Tags deshalb direkt
  nach dem Anlegen, sobald der Container im Pool ist.
- **SSH in die Container:** Neue Container bekommen den öffentlichen Deployer-Schlüssel (siehe
  **Einstellungen**). ProxApps braucht deshalb SSH-Zugriff (Port 22) auf die IP des neuen Containers.
- **Sicherheitsnetz:** ProxApps startet, stoppt oder löscht nur Container, die den Tag `pk95proxapps` *und*
  den erwarteten Hostnamen tragen. Container aus Versionen vor 1.3 tragen noch den Tag `proxapps` und
  gelten weiter als eigene.
