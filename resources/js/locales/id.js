export const id = {
  // Dashboard
  progressMonitoring: 'Progres Monitoring BAPP/BAST',

  // Language
  languageLabel: 'Bahasa',
  langId: 'Indonesia',
  langEn: 'English',

  // Modal titles
  addTransaction: 'Tambah Transaksi',
  editTransaction: 'Edit Transaksi',
  resendTransaction: 'Kirim Ulang Transaksi',

  // Form section titles
  transactionInfo: 'Informasi Transaksi',
  progressInfo: 'Informasi Progress',
  fileAttachments: 'Lampiran Dokumen',
  approvalHistory: 'Riwayat Persetujuan',
  performanceGuarantee: 'Jaminan Pelaksanaan',
  downPayment: 'Uang Muka',
  poSummary: 'Ringkasan PO',

  // Field labels
  poNumber: 'Nomor PO',
  baType: 'Tipe BA',
  transactionName: 'Nama Transaksi',
  vendorName: 'Nama Vendor',
  transactionValue: 'Nilai Transaksi',
  contractValue: 'Nilai Kontrak',
  progressValue: 'Nilai Progress',
  progressWork: 'Progress Pekerjaan',
  progressPercent: 'Persentase Progress',
  currency: 'Mata Uang',
  picName: 'Nama PIC',
  picPosition: 'Jabatan PIC',
  picAddress: 'Alamat PIC',
  dpValue: 'Nilai Uang Muka',
  dpValidityStart: 'Masa Berlaku Mulai',
  dpValidityEnd: 'Masa Berlaku Selesai',
  guaranteeValidityEnd: 'Masa Berlaku Jaminan Pelaksanaan',
  deductionPercent: 'Persentase Potongan',
  retentionPercent: 'Persentase Retensi',

  // Placeholders
  selectPO: 'Pilih PO',
  selectBAType: 'Pilih Tipe BA',
  enterTransactionName: 'Masukkan Nama Transaksi',
  enterVendorName: 'Masukkan Nama Vendor',
  enterProgressValue: 'Masukkan Nilai Progress',
  enterProgressWork: 'Masukkan Progress Pekerjaan',

  // Form Labels (existing)
  deviationNotes: 'Keterangan Deviasi',
  deviationPlaceholder: 'Masukkan keterangan deviasi progress...',
  workCompleted: 'Selesai Dikerjakan',
  maintenanceCompleted: 'Selesai Masa Pemeliharaan',
  progressDocumentation: 'Dokumentasi Progress',
  progressDetail: 'Rincian Progress berdasarkan WBS yang telah ditandatangani oleh vendor',
  scanApprovalDoc: 'Scan dokumen persetujuan/BA/Surat, sesuai termin',
  otherDocuments: 'Dokumen lain yang dipersyaratkan oleh User',

  // Table columns
  colNo: 'No',
  colDocNum: 'Dokumen No',
  colCostComponent: 'Komponen Biaya',
  colPONo: 'No PO',
  colTotalUsed: 'Total Terpakai',
  colRealisation: 'Realisasi',
  colUnit: 'Satuan',
  colUnitPrice: 'Harga Satuan (Rp)',
  colInvoice: 'Invoice',
  colTotalPerBAPP: 'Total Per BAPP',
  colAction: 'Aksi',

  // Footer labels
  invoiceAmount: 'Nilai Tagihan',
  downPaymentDeduction: 'Potongan Uang Muka',
  downPaymentDeductionHint: 'Persen Potongan Uang Muka x Nilai Tagihan',
  clickToHide: 'Klik untuk sembunyikan detail',
  clickToShow: 'Klik untuk lihat detail',
  done: '✓ Selesai',
  remainingDownPayment: 'Sisa Potongan Uang Muka',
  remainingDownPaymentHint: 'Uang Muka (DP) - Potongan Uang Muka',
  retentionDeduction: 'Potongan Retensi',
  retentionDeductionHint1: '1. (Persen Retensi x Nilai Tagihan)',
  retentionDeductionHint2: '2. Jika Potong Retensi di Akhir dicentang, maka Potongan Retensi 0%',

  // Buttons
  add: 'Tambah',
  cancel: 'Batal',
  saveAsDraft: 'Simpan sebagai Draft',
  submitForApproval: 'Submit untuk Persetujuan',
  updateForApproval: 'Update untuk Persetujuan',
  update: 'Update',
  boq: 'BoQ',
  search: 'Cari',

  // Status
  draft: 'Draft',
  submittedForApproval: 'Diajukan untuk Persetujuan',
  approved: 'Disetujui',
  rejected: 'Ditolak',
  completed: 'Selesai',
  waiting: 'Menunggu',

  // Progress completion type
  progressCompletionType: 'Tipe Penyelesaian Progress',

  // Warnings
  warnGuaranteeExpired: 'Masa berlaku jaminan pelaksanaan telah berakhir',
  warnGuaranteeExpiredMsg: 'Pengajuan BAPP tidak dapat dilakukan. Harap perpanjang jaminan pelaksanaan terlebih dahulu.',
  warnDPExpiredMsg: 'Masa berlaku jaminan uang muka telah berakhir dan masih terdapat sisa potongan. Pengajuan tidak dapat dilakukan.',
  warnContractValueExceeded: 'Total nilai PO melebihi Contract Value. Pengajuan tidak dapat dilakukan.',
  warnPOAvailableInsufficient: 'Nilai tagihan melebihi sisa PO yang tersedia. Pengajuan tidak dapat dilakukan.',
  warnEditLocked: 'BAPP/BAST sedang dalam proses approval. Edit hanya tersedia setelah ditolak.',
  warnApproved: 'BAPP/BAST telah disetujui',

  // Info labels
  poAvailable: 'PO Tersedia',
  totalInvoice: 'Total Invoice',
  nilaiTagihan: 'Nilai Tagihan',
  potonganUangMuka: 'Potongan Uang Muka',
  potonganRetensi: 'Potongan Retensi',
  sisaPotonganUangMuka: 'Sisa Potongan Uang Muka',

  // File upload labels
  approvedSCurved: 'Approved S Curved',
  documentationProgress: 'Dokumentasi Progress',
  progressDetail2: 'Rincian Progress',
  approvalDocument: 'Dokumen Persetujuan',
  guaranteeDocument: 'Dokumen Jaminan',

  // Attention note
  attentionRequired: 'Perhatian: Semua kolom bertanda',
  attentionRequired2: 'wajib diisi.',

  // Approval table headers
  approvalNo: 'No',
  approvalName: 'Nama',
  approvalLevel: 'Level Persetujuan',
  approvalActionDate: 'Tanggal Aksi',
  approvalStatus: 'Status',
  approvalComment: 'Komentar',

  // Toast messages
  submissionSuccess: 'Pengajuan berhasil!',
  submissionError: 'Pengajuan gagal. Coba lagi.',
  uploadFailed: 'Upload dokumen gagal!',
  requiredFiles: 'Mohon upload file yang diperlukan.',
};
