// Isi lembar disposisi dan kalimat saran Kasi TUUD.
// Untuk menambah atau mengubah kalimat, cukup edit TEMPLATE di bawah lalu jalankan: npm run prod

const isi = (utama, sub = []) => ({ utama, sub });

// Urutan dan nomornya mengikuti lembar disposisi RS
export const DITERUSKAN = [
  [
    ['1', isi('Waka')],
    ['2', isi('Ketua Komite Medik')],
    ['3', isi('SMF Gol IV')],
    ['4', isi('Ka SPI')],
    ['5', isi('Kabag Ren & Keuangan', ['Kasi Renproggar', 'Bendahara', 'Asuransi dan Klaim BPJS', 'Paku'])],
    ['6', isi('Kabag Yan', ['Kasi Minkes', 'Kasi Jangmed', 'Kasi Jangum'])],
    ['7', isi('Kabag Log dan SIMAK BMN', ['Kasiminlog', 'Kaur Simak'])],
    ['8', isi('Ka UKPBJ', ['PP Farmasi', 'PP Bahan Makan Pasien', 'PP Matum', 'PP Alkes dan Har Alkes', 'PP Konstruksi'])],
    ['9', isi('Kasi IT/SIMRS', ['Infokes', 'Pemasaran'])],
    ['10', isi('Komite', ['Kommed', 'Etik dan Hukum', 'Komwat', 'Nakes Lain', 'PPI', 'K3 RS'])],
  ],
  [
    ['10', isi('Ka MPP / Case Manager')],
    ['11', isi('Kasi TUUD', ['Kaur Pam', 'Kaur Pers', 'Kaur Dal', 'Juryar'])],
    ['12', isi('Ka Primkop Kartika Rumkit')],
    ['13', isi('Unit Khusus', ['Ka MCU', 'Ka Klinik Pav. Cendana', 'Onkologi Terpadu', 'Unit HD'])],
    ['14', isi('Kabag Diklat Litbangkes', ['Kasi Dik Nakes', 'Kasi Nakes Lain', 'Kasi Lat', 'Kasi Litbangkes'])],
    ['15', isi('Ka Instal', ['Watnap', 'Watlan', 'Farmasi', 'Rehabmedik', 'Jangdiag', 'Kabed', 'Jangwat', 'IGD'])],
    ['16', isi('Kadep', ['Bedah', 'Obgyn dan IKA', 'P Dalam', 'Jantung dan Paru', 'Mata', 'THT dan Kulkel', 'P Saraf dan Jiwa', 'Gilut'])],
    ['17', isi('Komkoordik')],
    ['18', isi('Ketua Persit Anak Ranting 2')],
  ],
];

// Nama lengkap untuk disimpan, supaya "Farmasi" tetap jelas tanpa judul barisnya
const AWALAN = { 'Ka Instal': 'Ka Instal', Kadep: 'Kadep', Komite: 'Komite' };
export const namaSub = (utama, sub) => (AWALAN[utama] && sub !== 'Kommed' && sub !== 'Komwat' ? `${AWALAN[utama]} ${sub}` : sub);

export const TINDAKAN = [
  ['Tindak lanjuti', 'Ajukan Saran & Pertimbangan', 'Sebagai Referensi', 'Pedomani', 'UDL', 'UDK', 'Edarkan'],
  ['Pelajari dan Laporkan HalJol', 'Buat Laporan Lanjutan', 'Monitor / Pantau Selanjutnya', 'Arsipkan', 'Ka Rumkit Hadir'],
];

/*
 | kata: awal kata yang dicari di perihal, huruf besar/kecil tidak berpengaruh.
 | saran: kalimat pertama dipakai otomatis, sisanya menjadi pilihan.
 | ke, tindakan: usulan untuk pimpinan. Namanya harus sama dengan daftar di atas.
 */
export const TEMPLATE = [
  {
    nama: 'Izin ibadah atau cuti',
    kata: ['umroh', 'umrah', 'haji', 'ibadah', 'cuti', 'izin', 'ijin', 'luar negeri'],
    saran: [
      'Mohon arahan. Saran diteruskan ke Kaur Pers untuk diperiksa kelengkapan persyaratannya dan diproses sesuai ketentuan.',
      'Persyaratan sudah lengkap. Mohon persetujuan untuk diterbitkan surat izinnya.',
      'Persyaratan belum lengkap. Saran dikembalikan ke pemohon untuk dilengkapi.',
    ],
    ke: ['Kaur Pers'], tindakan: ['Tindak lanjuti'],
  },
  {
    nama: 'Undangan, rapat, atau upacara',
    kata: ['undangan', 'rapat', 'upacara', 'sertijab', 'peresmian', 'audiensi', 'kunjungan'],
    saran: [
      'Mohon arahan, apakah Karumkit berkenan hadir atau menunjuk perwakilan.',
      'Saran diwakilkan kepada pejabat terkait dan melaporkan hasilnya.',
      'Saran diteruskan ke bagian terkait untuk menyiapkan bahan dan pelaksanaannya.',
    ],
    ke: [], tindakan: ['Ka Rumkit Hadir'],
  },
  {
    nama: 'Pelatihan, seminar, atau workshop',
    kata: ['pelatihan', 'seminar', 'workshop', 'webinar', 'diklat', 'kursus', 'sosialisasi', 'bimtek', 'simposium'],
    saran: [
      'Mohon arahan. Saran diteruskan ke Kabag Diklat Litbangkes untuk menentukan peserta sesuai kebutuhan dan anggaran.',
      'Saran disetujui, peserta membuat laporan hasil kegiatan.',
    ],
    ke: ['Kabag Diklat Litbangkes', 'Kasi Lat'], tindakan: ['Tindak lanjuti'],
  },
  {
    nama: 'Praktik, magang, atau penelitian',
    kata: ['praktik', 'praktek', 'pkl', 'magang', 'penelitian', 'studi', 'mahasiswa', 'residen', 'koas', 'coass', 'skripsi'],
    saran: [
      'Mohon arahan. Saran diteruskan ke Kabag Diklat Litbangkes dan Komkoordik untuk diproses sesuai ketentuan.',
      'Saran ditelaah dulu daya tampung dan kerja samanya sebelum diberi jawaban.',
    ],
    ke: ['Kabag Diklat Litbangkes', 'Komkoordik'], tindakan: ['Tindak lanjuti'],
  },
  {
    nama: 'Sistem, aplikasi, atau jaringan',
    kata: ['simrs', 'aplikasi', 'sistem', 'jaringan', 'internet', 'komputer', 'printer', 'server', 'website', 'notifikasi', 'software'],
    saran: [
      'Mohon arahan. Saran diteruskan ke Kasi IT/SIMRS untuk ditelaah dan ditindaklanjuti.',
      'Saran IT/SIMRS berkoordinasi dengan unit pemohon dan melaporkan perkembangannya.',
    ],
    ke: ['Kasi IT/SIMRS'], tindakan: ['Tindak lanjuti'],
  },
  {
    nama: 'Perbaikan atau pemeliharaan',
    kata: ['perbaikan', 'pemeliharaan', 'kerusakan', 'rusak', 'renovasi', 'kalibrasi', 'servis', 'service'],
    saran: [
      'Mohon arahan. Saran diteruskan ke Kabag Log dan SIMAK BMN untuk pengecekan dan tindak lanjut perbaikan.',
      'Saran dicek dulu kondisinya di lapangan dan dilaporkan kebutuhan biayanya.',
    ],
    ke: ['Kabag Log dan SIMAK BMN', 'Kaur Dal'], tindakan: ['Tindak lanjuti'],
  },
  {
    nama: 'Pengadaan atau permintaan barang',
    kata: ['pengadaan', 'pembelian', 'permintaan barang', 'permohonan barang', 'alkes', 'alat kesehatan', 'penawaran', 'obat', 'bmhp', 'atk'],
    saran: [
      'Mohon arahan. Saran diteruskan ke Ka UKPBJ dan Kabag Ren & Keuangan untuk ditelaah kebutuhan dan ketersediaan anggarannya.',
      'Saran disetujui sesuai prioritas kebutuhan dan ketersediaan anggaran.',
    ],
    ke: ['Ka UKPBJ', 'Kabag Ren & Keuangan'], tindakan: ['Ajukan Saran & Pertimbangan'],
  },
  {
    nama: 'BPJS, klaim, atau asuransi',
    kata: ['bpjs', 'klaim', 'asuransi', 'jkn'],
    saran: [
      'Mohon arahan. Saran diteruskan ke bagian Asuransi dan Klaim BPJS untuk ditindaklanjuti dan dilaporkan hasilnya.',
      'Saran dipelajari bersama Komite Medik sebelum diberi tanggapan.',
    ],
    ke: ['Asuransi dan Klaim BPJS'], tindakan: ['Tindak lanjuti'],
  },
  {
    nama: 'Kerja sama',
    kata: ['kerja sama', 'kerjasama', 'pks', 'mou', 'perjanjian'],
    saran: [
      'Mohon arahan. Saran naskah kerja sama dipelajari dulu oleh bagian terkait sebelum ditandatangani.',
      'Saran diteruskan ke Komite Etik dan Hukum untuk ditelaah isinya.',
    ],
    ke: ['Kabag Ren & Keuangan', 'Komite Etik dan Hukum'], tindakan: ['Pelajari dan Laporkan HalJol'],
  },
  {
    nama: 'Anggaran atau pembayaran',
    kata: ['anggaran', 'pembayaran', 'tagihan', 'honor', 'insentif', 'remunerasi', 'biaya', 'dana', 'rab', 'keuangan', 'invoice'],
    saran: [
      'Mohon arahan. Saran diteruskan ke Kabag Ren & Keuangan untuk ditelaah dan diproses sesuai ketentuan.',
      'Saran dicek dulu ketersediaan anggarannya dan dilaporkan.',
    ],
    ke: ['Kabag Ren & Keuangan'], tindakan: ['Ajukan Saran & Pertimbangan'],
  },
  {
    nama: 'Keluhan atau pengaduan',
    kata: ['keluhan', 'komplain', 'pengaduan', 'aduan', 'somasi'],
    saran: [
      'Mohon arahan. Saran diteruskan ke Ka MPP / Case Manager untuk klarifikasi dan penyelesaian, lalu melaporkan hasilnya.',
      'Saran segera diklarifikasi dengan unit terkait dan disiapkan jawaban tertulis.',
    ],
    ke: ['Ka MPP / Case Manager', 'Ka SPI'], tindakan: ['Pelajari dan Laporkan HalJol'],
  },
  {
    nama: 'Personel, mutasi, atau penugasan',
    kata: ['personel', 'personil', 'mutasi', 'penugasan', 'satgas', 'pegawai', 'tenaga', 'pensiun', 'kenaikan pangkat', 'sprin', 'surat perintah', 'pppk', 'pns'],
    saran: [
      'Mohon arahan. Saran diteruskan ke Kaur Pers untuk didata dan diproses sesuai ketentuan.',
      'Saran disesuaikan dengan kebutuhan unit dan jumlah personel yang tersedia.',
    ],
    ke: ['Kaur Pers'], tindakan: ['Tindak lanjuti'],
  },
  {
    nama: 'Mutu atau akreditasi',
    kata: ['akreditasi', 'mutu', 'spo', 'sop', 'audit', 'insiden', 'keselamatan pasien'],
    saran: [
      'Mohon arahan. Saran diteruskan ke komite terkait untuk dipelajari dan ditindaklanjuti.',
      'Saran dijadikan bahan evaluasi dan dilaporkan hasil perbaikannya.',
    ],
    ke: ['Komite'], tindakan: ['Pelajari dan Laporkan HalJol'],
  },
  {
    nama: 'Laporan atau permintaan data',
    kata: ['laporan', 'permintaan data', 'data', 'rekapitulasi', 'rekap', 'evaluasi'],
    saran: [
      'Mohon arahan. Saran diteruskan ke bagian terkait untuk menyiapkan data sesuai batas waktu.',
      'Untuk diketahui. Saran diarsipkan setelah dibaca.',
    ],
    ke: [], tindakan: ['Tindak lanjuti'],
  },
  {
    nama: 'Edaran atau pemberitahuan',
    kata: ['edaran', 'pemberitahuan', 'pengumuman', 'telegram', 'peraturan', 'keputusan', 'juknis', 'petunjuk', 'himbauan', 'imbauan'],
    saran: [
      'Untuk diketahui. Saran diedarkan ke unit terkait untuk dipedomani.',
      'Saran diteruskan ke unit terkait untuk dilaksanakan dan dilaporkan.',
    ],
    ke: [], tindakan: ['Pedomani', 'Edarkan'],
  },
];

export const UMUM = {
  nama: 'Umum',
  saran: [
    'Mohon arahan dan petunjuk lebih lanjut.',
    'Saran diteruskan ke unit terkait untuk ditindaklanjuti dan dilaporkan hasilnya.',
    'Untuk diketahui. Saran diarsipkan.',
  ],
  ke: [], tindakan: [],
};

// Kecocokan dihitung dari awal kata, jadi "data" tidak cocok dengan "mendata"
export function cariTemplate(perihal) {
  const teks = ` ${(perihal || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ')} `;
  let terbaik = UMUM;
  let skor = 0;
  TEMPLATE.forEach((t) => {
    const nilai = t.kata.reduce((n, kata) => n + (teks.includes(` ${kata}`) ? 1 + kata.length / 100 : 0), 0);
    if (nilai > skor) {
      skor = nilai;
      terbaik = t;
    }
  });
  return terbaik;
}

const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'Nopember', 'Desember'];
export function tanggalPanjang(nilai) {
  // "2026-12-17" dibaca sebagai tanggal setempat, bukan UTC
  const d = new Date(/^\d{4}-\d{2}-\d{2}$/.test(nilai || '') ? `${nilai}T00:00:00` : nilai || '');
  return isNaN(d) ? '-' : `${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}`;
}
export function tanggalJam(nilai) {
  const d = new Date(nilai || '');
  return isNaN(d) ? '-' : `${tanggalPanjang(nilai)}, pukul ${String(d.getHours()).padStart(2, '0')}.${String(d.getMinutes()).padStart(2, '0')}`;
}
