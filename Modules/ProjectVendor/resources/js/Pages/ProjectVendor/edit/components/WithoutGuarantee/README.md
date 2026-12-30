# TanpaGuarantee Components

Folder ini berisi komponen untuk skema retensi **tanpa guarantee (WithGuarantee = false)**.

## Skema yang Tersedia

- **SkemaA.jsx** - Potong Diakhir, Realisasi Sama, Max 95%
- **SkemaB.jsx** - Potong Proporsional, Realisasi Sama, Max 100%
- **SkemaC.jsx** - Potong Diakhir dengan Retensi dari Nilai PO, Max 94.5%
- **SkemaD.jsx** - Potong Proporsional, Realisasi Tidak Sama

## Database Flags

Semua skema di folder ini memiliki:
- `WithGuarantee = 0 / 'N' / false`

Perbedaan masing-masing skema ada pada kombinasi:
- `WithPotongDiakhir` vs `WithPotongProposional`
- `RealisasiSama` vs `RealisasiTidakSama`
- `CustomMaxProgress` (set vs null)
