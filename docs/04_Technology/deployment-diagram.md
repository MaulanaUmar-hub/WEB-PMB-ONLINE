# Deployment Diagram — PMB Online

> Disusun oleh: Muhammad Zaki Rayhan (Network/DevOps + QA) · Direview oleh: Rio Octara Abrialdi (Programmer) · v0.1 (draf) · 6 Desember 2026
>
> Kait ke dokumen lain: [topologi & IP plan](topologi-final-ip-plan.md) · [runbook deploy](runbook-deploy.md) · [ADR-001](../06_Governance/adr/ADR-001-tech-stack-dan-hosting.md).

![Deployment diagram PMB Online](diagrams/deployment-diagram.png)

Sumber diagram: [`diagrams/deployment-diagram.mmd`](diagrams/deployment-diagram.mmd). Ekspor gambar: `diagrams/deployment-diagram.png`.

## Node dan artefak

| Node | Artefak yang berjalan | Sumber artefak | Data |
|---|---|---|---|
| Laptop anggota | Kode, dokumen, skrip | Branch anggota | Dummy saja |
| GitHub | Repo dengan branch anggota → `dev` → `main` | Pull request | Tidak ada data pribadi |
| Staging | Nginx, aplikasi PMB, database staging | Branch `dev` | Dummy |
| Produksi / demo | Nginx + TLS, aplikasi PMB, database demo, folder unggahan, timer backup | Branch `main` (setelah CEO merge `dev → main`) | Dummy atau anonim; data asli hanya setelah UAT dengan mitra dan persetujuan mitra |
| Object storage | Backup terenkripsi | Skrip backup | Terenkripsi GPG |
| Laptop demo (LAN) | Salinan aplikasi dan database demo | Tag rilis `v1.0` | Dummy |

## Alur deploy

| Tahap | Pemicu | Yang dilakukan | Pelaksana |
|---|---|---|---|
| 1. Integrasi | PR anggota di-merge ke `dev` setelah 1 approval | Kode masuk `dev` | Rio dan anggota |
| 2. Staging | Setelah merge ke `dev` | SSH ke staging, tarik `dev`, jalankan migrasi DB dari DDL Bunga, restart aplikasi, uji asap | Zaki dengan Rio |
| 3. Uji sebelum gate | Sebelum setiap gate | Zaki menjalankan test case dari Ratu di staging | Zaki (QA) |
| 4. Rilis | CEO merge `dev → main` sebelum gate | Rio memberi tag (mis. `v1.0`) dan changelog | Maulana dan Rio |
| 5. Produksi / demo | Setelah tag | SSH ke produksi, tarik `main` pada tag, restart, uji asap | Zaki |
| 6. Rollback | Deploy gagal atau bug berat | Kembali ke tag sebelumnya; bila skema DB berubah, pulihkan database dari backup terakhir ([prosedur](backup-dan-pemulihan.md)) | Zaki dengan Bunga |

Aturan tambahan: tidak ada perubahan langsung di server tanpa lewat Git. Jika terpaksa, catat di notulen stand-up dan masukkan ke repo di hari yang sama.
