<?php

$provinsi = [
"00"=>"INDONESIA",
"11"=>"ACEH",
"12"=>"SUMATERA UTARA",
"13"=>"SUMATERA BARAT",
"14"=>"RIAU",
"15"=>"JAMBI",
"16"=>"SUMATERA SELATAN",
"17"=>"BENGKULU",
"18"=>"LAMPUNG",
"19"=>"KEPULAUAN BANGKA BELITUNG",
"21"=>"KEPULAUAN RIAU",
"31"=>"DKI JAKARTA",
"32"=>"JAWA BARAT",
"33"=>"JAWA TENGAH",
"34"=>"DI YOGYAKARTA",
"35"=>"JAWA TIMUR",
"36"=>"BANTEN",
"51"=>"BALI",
"52"=>"NUSA TENGGARA BARAT",
"53"=>"NUSA TENGGARA TIMUR",
"61"=>"KALIMANTAN BARAT",
"62"=>"KALIMANTAN TENGAH",
"63"=>"KALIMANTAN SELATAN",
"64"=>"KALIMANTAN TIMUR",
"65"=>"KALIMANTAN UTARA",
"71"=>"SULAWESI UTARA",
"72"=>"SULAWESI TENGAH",
"73"=>"SULAWESI SELATAN",
"74"=>"SULAWESI TENGGARA",
"75"=>"GORONTALO",
"76"=>"SULAWESI BARAT",
"81"=>"MALUKU",
"82"=>"MALUKU UTARA",
"91"=>"PAPUA BARAT",
"92"=>"PAPUA BARAT DAYA",
"94"=>"PAPUA",
"95"=>"PAPUA SELATAN",
"96"=>"PAPUA TENGAH",
"97"=>"PAPUA PEGUNUNGAN"
];

$judulPertanyaan = [
"P1.1 IMB",
"P1.2 Struktur Bangunan",
"P1.3 Fasilitas Evakuasi",
"P1.4 Fasilitas Keamanan",
"P1.5 Akses Disabilitas",
"P2.1 Kebijakan SPAB",
"P2.2 Kajian Risiko",
"P2.3 Protap Darurat",
"P2.4 Tim Siaga",
"P2.5 Simulasi",
"P2.6 RKAS SPAB",
"P2.7 Rencana Kesinambungan",
"P3.1 Pelatihan Guru",
"P3.2 Sosialisasi SPAB",
"P3.3 Pelatihan Peserta Didik",
"P3.4 Integrasi PRB",
"P3.5 Intrakurikuler",
"P3.6 Materi KIE"
];

if(isset($_POST["download"])){

    $kodeProvinsi=$_POST["provinsi"];

    $url="https://inarisk2.bnpb.go.id/api/spab/sekolah-vs-bencana/00";

    $context=stream_context_create([
        "http"=>[
            "method"=>"GET",
            "header"=>"User-Agent: Mozilla/5.0\r\n"
        ]
    ]);

    $json=file_get_contents($url,false,$context);

    if(!$json){
        die("Gagal mengambil data API");
    }

    $hasil=json_decode($json,true);

    if(!isset($hasil["data"])){
        die("Data API tidak valid");
    }

    $rows=$hasil["data"];

    if($kodeProvinsi!="00"){

        $rows=array_filter($rows,function($r) use($kodeProvinsi){

            return $r["level0"]==$kodeProvinsi;

        });

    }

    $namaFile="SPAB_".$provinsi[$kodeProvinsi]."_".date("Ymd_His").".csv";

    header("Content-Type:text/csv;charset=UTF-8");
    header("Content-Disposition:attachment; filename=\"$namaFile\"");

    $fp=fopen("php://output","w");

    fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));

    $header=[
        "ID Survey",
        "NPSN",
        "Nama Sekolah",
        "Penanggung Jawab",
        "Jabatan",
        "Provinsi",
        "Kabupaten",
        "Kecamatan",
        "Latitude",
        "Longitude"
    ];

    foreach($judulPertanyaan as $j){

        $header[]=$j;

    }

    $header[]="Skor Pilar 1";
    $header[]="Skor Pilar 2";
    $header[]="Skor Pilar 3";

    $header[]="Gempa";
    $header[]="Tsunami";
    $header[]="Banjir";
    $header[]="Longsor";
    $header[]="Gunung Api";
    $header[]="Cuaca Ekstrem";
    $header[]="Kekeringan";
    $header[]="Karhutla";

    fputcsv($fp,$header);

    foreach($rows as $r){

        $csv=[];

        $csv[]=$r["idsurvey"]??"";
        $csv[]=$r["npsn"]??"";
        $csv[]=$r["schoolname"]??"";
        $csv[]=$r["penanggungjawab"]??"";
        $csv[]=$r["jabatan"]??"";
        $csv[]=$provinsi[$r["level0"]]??"";
        $csv[]=$r["level1"]??"";
        $csv[]=$r["level2"]??"";
        $csv[]=$r["latitude"]??"";
        $csv[]=$r["longitude"]??"";
                // ============================
        // 18 Pertanyaan
        // ============================

        for($i=1;$i<=18;$i++){

            $key="quest_".$i;

            $nilai=$r["answer"][$key] ?? 0;

            $csv[]=$nilai==1 ? "Ya" : "Tidak";

        }

        // ============================
        // Skor Pilar
        // ============================

        $csv[]=$r["pilar"]["PILAR 1"] ?? "";
        $csv[]=$r["pilar"]["PILAR 2"] ?? "";
        $csv[]=$r["pilar"]["PILAR 3"] ?? "";

        // ============================
        // Daftar Bencana
        // ============================

        $bencana=[
            "gempabumi"=>"",
            "tsunami"=>"",
            "banjir"=>"",
            "tanahlongsor"=>"",
            "letusangunungapi"=>"",
            "cuacaekstrem"=>"",
            "kekeringan"=>"",
            "kebakaranhutan"=>""
        ];

        if(isset($r["bencana"])){

            foreach($r["bencana"] as $b){

                $nama=strtolower($b["bencana"]);

                if(isset($bencana[$nama])){

                    $bencana[$nama]=$b["status"];

                }

            }

        }

        $csv[]=$bencana["gempabumi"];
        $csv[]=$bencana["tsunami"];
        $csv[]=$bencana["banjir"];
        $csv[]=$bencana["tanahlongsor"];
        $csv[]=$bencana["letusangunungapi"];
        $csv[]=$bencana["cuacaekstrem"];
        $csv[]=$bencana["kekeringan"];
        $csv[]=$bencana["kebakaranhutan"];

        fputcsv($fp,$csv);

    }

    fclose($fp);

    exit;

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<title>SPAB Downloader</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{

background:#edf2f7;

font-family:Segoe UI;

}

.card{

margin-top:60px;

border:none;

border-radius:15px;

box-shadow:0 10px 25px rgba(0,0,0,.15);

}

.card-header{

background:#0d6efd;

color:white;

font-size:24px;

font-weight:bold;

text-align:center;

padding:20px;

}

.btn-success{

padding:14px;

font-size:18px;

}

</style>

</head>

<body>

<div class="container">

<div class="row justify-content-center">

<div class="col-lg-7">

<div class="card">

<div class="card-header">

DOWNLOAD DATA EMONEV SPAB

</div>

<div class="card-body">

<form method="post">

<div class="mb-3">

<label class="form-label">

Pilih Lokasi

</label>

<select class="form-select" name="provinsi">

<?php

foreach($provinsi as $kode=>$nama){

echo "<option value='$kode'>$nama</option>";

}

?>

</select>

</div>

<div class="alert alert-info">

Sumber data:<br>

Data terhimpun melalui pengisian pada fitur Emonev SPAB di inaRISK Personal

</div>

<button

type="submit"

name="download"

class="btn btn-success w-100">

DOWNLOAD CSV

</button>


</form>

</div>

</div>

</div>

</div>

</div>


</body>

</html>