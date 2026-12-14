# 04_Technology — Technology Architecture & Security

**Pemilik:** Muhammad Zaki Rayhan (Network/DevOps + QA)

Status berkas: ✅ = draf selesai di repo (tetap perlu review PR dan bukti eksekusi) · ⬜ = belum ada.

## Target P13 (Gate 1)
<<<<<<< HEAD
- ✅ `topologi-as-is.png` & `topologi-to-be.png`: kondisi jaringan di lokasi mitra (topologi to-be sisi server sudah ada di `topologi-final-ip-plan.md`)
- ✅ `kebutuhan-non-fungsional.md`: performa, keamanan, ketersediaan, kompatibilitas ponsel (asumsi sementara ada di `topologi-final-ip-plan.md` §3)

## PR sebelum P14
- ✅ `opsi-hosting.md`: dua opsi hosting beserta biaya (isinya sudah dipadatkan di ADR-001 dan `tco-12-bulan.md`)
- ✅ `deployment-diagram.md` + `diagrams/deployment-diagram.{mmd,png}`

## P14 (Gate 2)
- ✅ [`topologi-final-ip-plan.md`](topologi-final-ip-plan.md) + `diagrams/topologi-final.{mmd,png}`: topologi final dan IP plan
- ✅ [`checklist-keamanan.md`](checklist-keamanan.md): 39 kontrol (status ☐ sampai diverifikasi di server)
- ✅ [`runbook-deploy.md`](runbook-deploy.md): langkah deploy ke staging; **eksekusi dan bukti menunggu server nyata**
- ✅ [ADR-001](../06_Governance/adr/ADR-001-tech-stack-dan-hosting.md): tech stack dan hosting (menunggu `[isi Rio]`, `[isi Bunga]`, dan persetujuan CEO)

## PR sebelum P15
- ✅ [`tco-12-bulan.md`](tco-12-bulan.md): estimasi biaya infrastruktur 12 bulan

## P15 (Gate 3)
- ✅ `runbook-deploy.md` §8–§10: deploy demo (URL/LAN) dan HTTPS
- ✅ [`backup-dan-pemulihan.md`](backup-dan-pemulihan.md) + `config/`: backup terjadwal dan prosedur restore

## Sebelum P16
- ✅ [`checklist-kesiapan-demo.md`](checklist-kesiapan-demo.md): internet cadangan, akun demo, data demo, video cadangan
=======
-  ✅ `topologi-as-is.png` & `topologi-to-be.png`: kondisi jaringan di lokasi mitra (topologi to-be sisi server sudah ada di `topologi-final-ip-plan.md`)
-  ✅ [`kebutuhan-non-fungsional.md`](kebutuhan-non-fungsional.md): performa, keamanan, ketersediaan, kompatibilitas ponsel (asumsi sementara ada di `topologi-final-ip-plan.md` §3)

## PR sebelum P14
-  ✅ [`opsi-hosting.md`](opsi-hosting.md): dua opsi hosting beserta biaya (isinya sudah dipadatkan di ADR-001 dan `tco-12-bulan.md`)
-  ✅ [`deployment-diagram.md`](deployment-diagram.md) + `diagrams/deployment-diagram.{mmd,png}`

## P14 (Gate 2)
-  ✅ [`topologi-final-ip-plan.md`](topologi-final-ip-plan.md) + `diagrams/topologi-final.{mmd,png}`: topologi final dan IP plan
-  ✅ [`checklist-keamanan.md`](checklist-keamanan.md): 39 kontrol (status ☐ sampai diverifikasi di server)
-  ✅ [`runbook-deploy.md`](runbook-deploy.md): langkah deploy ke staging; **eksekusi dan bukti menunggu server nyata**
-  ✅ [ADR-001](../06_Governance/adr/ADR-001-tech-stack-dan-hosting.md): tech stack dan hosting (menunggu `[isi Rio]`, `[isi Bunga]`, dan persetujuan CEO)

## PR sebelum P15
-  ⬜ [`tco-12-bulan.md`](tco-12-bulan.md): estimasi biaya infrastruktur 12 bulan

## P15 (Gate 3)
-  ⬜ `runbook-deploy.md` §8–§10: deploy demo (URL/LAN) dan HTTPS
-  ⬜ [`backup-dan-pemulihan.md`](backup-dan-pemulihan.md) + `config/`: backup terjadwal dan prosedur restore

## Sebelum P16
-  ⬜ [`checklist-kesiapan-demo.md`](checklist-kesiapan-demo.md): internet cadangan, akun demo, data demo, video cadangan

## Folder `config/`
Skrip dan templat yang dirujuk runbook: `provision-baseline.sh`, `nginx-pmb.conf.template`, `pmb-app.service.template`, `backup.sh`, `restore.sh`, `backup.env.example`, `pmb-backup.service`, `pmb-backup.timer`. Rahasia asli (`backup.env`, `app.env`, kunci GPG) **tidak boleh** di-commit.
>>>>>>> 8f5792a5bc8e01461a2309c7f7030b9f5a5696b8

## Folder `Diagram/`
Sumber Mermaid (`.mmd`) dan ekspor gambar (`.png`) disimpan bersama sesuai [Definition of Done](../06_Governance/definition-of-done.md).
 
