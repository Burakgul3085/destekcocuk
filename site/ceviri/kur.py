"""Çeviri programını kurar: kendi klasöründe Python ortamı + resmî OPUS-MT modeli (Helsinki Üniversitesi, CC BY 4.0).

Kullanım:  python3.12 kur.py /srv/destekcocuk/ceviri      (Windows:  py -3.12 kur.py C:\\tools\\ceviri)
Bitince ekrana .env dosyasına yazılacak iki satırı basar. Yeniden çalıştırmak zararsızdır; eksik olanı tamamlar.
"""
import hashlib
import os
import shutil
import subprocess
import sys
import urllib.request
import venv
import zipfile

ADRES = "https://object.pouta.csc.fi/Tatoeba-MT-models/tur-eng/opusTCv20210807+bt_transformer-big_2022-03-17.zip"
OZET = "59a0280099e09d0f32f18688c07ac5a5fc679e3a09bc843facb29f7b63aa9af3"
BURASI = os.path.dirname(os.path.abspath(__file__))


def ozet(yol):
    h = hashlib.sha256()
    with open(yol, "rb") as f:
        for parca in iter(lambda: f.read(1 << 20), b""):
            h.update(parca)
    return h.hexdigest()


def main():
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    if sys.version_info < (3, 12):
        sys.exit("Python 3.12 ya da yenisi gerekli.")
    hedef = os.path.abspath(sys.argv[1])
    ortam, model, gecici = (os.path.join(hedef, x) for x in ("ortam", "model", "indirilen"))
    bin_ = os.path.join(ortam, "Scripts" if os.name == "nt" else "bin")
    python = os.path.join(bin_, "python.exe" if os.name == "nt" else "python")
    os.makedirs(hedef, exist_ok=True)

    if not os.path.exists(python):
        print("Python ortamı hazırlanıyor...")
        venv.create(ortam, with_pip=True)
    subprocess.run([python, "-m", "pip", "install", "-q", "--disable-pip-version-check", "--only-binary=:all:", "-r", os.path.join(BURASI, "gereksinimler.txt")], check=True)

    if not os.path.exists(os.path.join(model, "target.spm")):
        os.makedirs(gecici, exist_ok=True)
        zip_ = os.path.join(gecici, "model.zip")
        if not os.path.exists(zip_) or ozet(zip_) != OZET:
            print("Model indiriliyor (832 MB)...")
            urllib.request.urlretrieve(ADRES, zip_)
        if ozet(zip_) != OZET:
            sys.exit("İndirilen dosya beklenen dosya değil, kurulum durduruldu.")
        acik = os.path.join(gecici, "acik")
        with zipfile.ZipFile(zip_) as z:
            z.extractall(acik)
        print("Model küçültülüyor...")
        cevirici = os.path.join(bin_, "ct2-opus-mt-converter" + (".exe" if os.name == "nt" else ""))
        subprocess.run([cevirici, "--model_dir", acik, "--output_dir", model, "--quantization", "int8", "--force"], check=True)
        for ad in ("LICENSE", "README.md", "source.spm", "target.spm"):
            shutil.copy(os.path.join(acik, ad), model)
    shutil.rmtree(gecici, ignore_errors=True)

    print("Deneniyor...")
    cevap = subprocess.run([python, os.path.join(BURASI, "cevir.py")], input='{"metinler": ["Küçük ördek göle atladı."]}'.encode(), capture_output=True, env={**os.environ, "CEVIRI_MODEL": model})
    if cevap.returncode:
        sys.exit(cevap.stderr.decode(errors="replace"))
    print(cevap.stdout.decode())
    print(f"\nKuruldu. site/.env dosyasına yazın:\nCEVIRI_PYTHON={python}\nCEVIRI_MODEL={model}")


if __name__ == "__main__":
    main()
