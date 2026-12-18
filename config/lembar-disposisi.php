<?php

/*
 | Isi lembar disposisi cetak, mengikuti formulir Word RS.
 | {Teks} atau {Teks|Nama} = bisa dicentang. "Nama" harus sama dengan resources/js/Components/Surat/disposisi.js.
 | **Teks** = tebal.
 */
return [
    'diteruskan' => [
        [['1.', '**{WaKa|Waka}**'], ['10.', '**{Ka MPP / Case Manager}**']],
        [['2.', '**{Ketua Komite Medik}**'], ['11.', '**{Kasi TUUD}** : {Kaur Pam}, {Kaur Pers}, {Kaur Dal}, {Juryar}']],
        [['3.', '**{SMF Gol IV}**'], ['12.', '**{Ka Primkop|Ka Primkop Kartika Rumkit}** Kartika Rumkit']],
        [['4.', '**{Ka SPI}**'], ['13.', '**{Unit Khusus}** : **Ka** Paviliun Cendana ({Ka MCU}, {Ka Klinik Pav.Cendana|Ka Klinik Pav. Cendana}), {Onkologi Terpadu}, {Unit HD}']],
        [['5.', "**{Kabag Ren & Keuangan}** :\n{Kasi Renproggar}, {Bendahara}, {Asuransi dan Klaim BPJS}, {Paku}"], ['14.', '**{Kabag Diklat Litbangkes}** : {Kasi Dik Nakes}, {Kasi Nakes Lain}, {Kasi Lat}, {Kasi Litbangkes}']],
        [['6.', "**{Kabag Yan}** :\n{Kasi Minkes}, {Jangmed|Kasi Jangmed}, {Jangum|Kasi Jangum}"], ['15.', '**{Ka Instal}** : {Watnap|Ka Instal Watnap}, {Watlan|Ka Instal Watlan}, {Farmasi|Ka Instal Farmasi}, {Rehabmedik|Ka Instal Rehabmedik}, {Jangdiag|Ka Instal Jangdiag}, {Kabed|Ka Instal Kabed}, {Jangwat|Ka Instal Jangwat}, {IGD|Ka Instal IGD}']],
        [['7.', '**{Kabag Log dan SIMAK BMN}** : {Kasiminlog}, {Kaur Simak}'], ['16.', '**{Kadep}** : {Bedah|Kadep Bedah}, {Obgyn dan IKA|Kadep Obgyn dan IKA}, {P Dalam|Kadep P Dalam}, {Jantung dan Paru|Kadep Jantung dan Paru}, {Mata|Kadep Mata}, {THT dan Kulkel|Kadep THT dan Kulkel}, {P Saraf dan Jiwa|Kadep P Saraf dan Jiwa}, {Gilut|Kadep Gilut}']],
        [['8.', '**{Ka UKPBJ}** : {PP Farmasi}, {PP Bahan Makan Pasien}, {PP Matum}, {PP Alkes dan Har Alkes}, {PP Konstruksi}'], ['17.', '**{Komkoordik}**']],
        [['9.', '**{Kasi IT/ SIMRS|Kasi IT/SIMRS}**, {Infokes} dan {Pemasaran}'], ['18.', '**{Ketua Persit|Ketua Persit Anak Ranting 2}** Anak Ranting 2']],
        [['10.', '**{Komite}** : {Kommed}, {Etik dan Hukum|Komite Etik dan Hukum}, {Komwat}, {Nakes Lain|Komite Nakes Lain}, {PPI|Komite PPI}, {K3 RS|Komite K3 RS}'], ['19.', '']],
    ],
    'tindakan' => [
        ['Tindak lanjuti', 'Pelajari dan Laporkan HalJol'],
        ['Ajukan Saran & Pertimbangan', 'Buat Laporan Lanjutan'],
        ['Sebagai Referensi', 'Monitor / Pantau Selanjutnya'],
        ['Pedomani', 'Arsipkan'],
        ['UDL', 'Ka Rumkit Hadir'],
        ['UDK', 'Agar diwakili Oleh :'],
        ['Edarkan', '...'],
    ],
];
