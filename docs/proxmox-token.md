# Proxmox-Token mit minimalen Rechten

Diese Variante beschränkt alle Schreibrechte auf einen eigenen Pool. Bestehende Gäste kann PK95 ProxApps
dann technisch nicht verändern. Auf einem Proxmox-Host als root ausführen:

```bash
pvesh create /pools --poolid proxapps --comment "Von ProxApps ausgerollte Container"
pveum role add ProxAppsRead    --privs "VM.Audit,Datastore.Audit,Sys.Audit,SDN.Audit,Pool.Audit"
pveum role add ProxAppsDeploy  --privs "VM.Allocate,VM.Audit,VM.Config.CPU,VM.Config.Memory,VM.Config.Disk,VM.Config.Network,VM.Config.Options,VM.PowerMgmt,VM.Snapshot,VM.Snapshot.Rollback,Pool.Audit"
pveum role add ProxAppsStorage --privs "Datastore.AllocateSpace,Datastore.AllocateTemplate,Datastore.Audit"
pveum user add proxapps@pve --comment "ProxApps"
pveum user token add proxapps@pve deploy --privsep 1      # Secret wird nur einmal angezeigt
for t in "--users proxapps@pve" "--tokens proxapps@pve!deploy"; do
  pveum acl modify /                      --roles ProxAppsRead    $t
  pveum acl modify /pool/proxapps         --roles ProxAppsDeploy  $t
  pveum acl modify /storage/local         --roles ProxAppsStorage $t   # Vorlagen-Speicher
  pveum acl modify /storage/local-zfs     --roles ProxAppsStorage $t   # Container-Speicher
  pveum acl modify /sdn/zones/localnetwork --roles PVESDNUser     $t   # Bridges/VLANs
done
```

Passe die Speichernamen (`local`, `local-zfs`) an deinen Host an.

Danach unter **Proxmox-Verbindungen → Neu** eintragen:

| Feld | Wert (Beispiel) |
|---|---|
| Name | frei wählbar, z. B. `Proxmox-Cluster` |
| Adresse | `https://192.0.2.2:8006` |
| Token-ID | `proxapps@pve!deploy` |
| Token-Secret | das Secret aus `pveum user token add` |
| Ressourcenpool (optional) | `proxapps` |
| TLS-Zertifikat | **Fingerabdruck festpinnen** (selbstsigniertes Zertifikat) oder **CA-Prüfung** |

Beim Festpinnen holt **Fingerabdruck abrufen** den SHA-256-Fingerabdruck. Vergleiche ihn mit dem in der
Proxmox-Oberfläche (Node → System → Zertifikate) und übernimm ihn mit **Übernehmen**. Mit **Prüfen & anlegen** testet
ProxApps den Token und speichert die Verbindung.

## Hinweise

- **Tags:** Proxmox prüft Tag-Rechte nur am Pfad `/vms/<id>`. ProxApps setzt die Tags deshalb direkt
  nach dem Anlegen, sobald der Container im Pool ist.
- **SSH in die Container:** Neue Container bekommen den öffentlichen Deployer-Schlüssel (siehe
  **Einstellungen**). ProxApps braucht deshalb SSH-Zugriff (Port 22) auf die IP des neuen Containers.
- **Sicherheitsnetz:** ProxApps startet, stoppt oder löscht nur Container, die den Tag `proxapps` *und*
  den erwarteten Hostnamen tragen.
