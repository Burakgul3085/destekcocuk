"""Türkçe metinleri İngilizceye çevirir. Hesap, anahtar ve internet gerekmez.

Girdi (stdin, JSON): {"metinler": ["..."], "adlar": {"Yunus Atılgan": "Yunus Atılgan"}}
Çıktı (stdout, JSON): {"metinler": ["...", null]}  (null: çeviride çocuk sitesine uymayan bir sözcük çıktı, insan bakmalı)
"adlar" çevrilmeden kalacak özel adlardır. Metin düz yazıdır; satır sonları ve madde işaretleri korunur.
"""
import json
import os
import re
import sys

BURASI = os.path.dirname(os.path.abspath(__file__))
MODEL = os.environ.get("CEVIRI_MODEL") or os.path.join(BURASI, "model")

KISALTMA = r"(?:Dr|Prof|Doç|Yrd|Av|Uzm|Psk|Op|Öğr|Gör|Sn|St|Mr|Mrs|Ms|No|Nr|vb|vs|bkz|çev|haz|ör|s|yy|M\.Ö|M\.S|[A-ZÇĞİÖŞÜ])"
CUMLE_SONU = re.compile(r"(?<=[.!?…])([\"”’'»)]*)\s+(?=[\"“‘«(\-–—]*[A-ZÇĞİÖŞÜ0-9])")
BAS = re.compile(r"^([\s\"‘'(*•·\-–—]*(?:\d{1,2}[.)]\s+)?[\"‘(]*)")
SON = re.compile(r"([\s\"’')]*)$")
HARF = re.compile(r"[^\W\d_]")
# Modelin her cümlede olduğu gibi bıraktığı sıradan adlar: özel adın yerine geçici olarak konur
# Çocuk sitesinde çeviri yanlışıyla bile görünmemesi gereken sözcükler
UYGUNSUZ = re.compile(r"\b(?:sluts?|slutty|whores?|bitch(?:es)?|bastards?|sex|sexy|sexual|sexually|porn\w*|nudes?|naked|horny|boobs?|tits?|dicks?|cocks?|cunts?|puss(?:y|ies)|penis|vagina|asshole|arse(?:hole)?|ass|fuck\w*|shit\w*|crap|damn|hookers?|prostitut\w*|rap(?:e|ed|ist|ing)|orgasm\w*|erotic\w*|fag(?:got)?s?|nigg\w*|retard(?:ed|s)?|drunk|booze|suicide|kill yourself)\b", re.I)
VEKIL = ["Mehmet", "Ahmet", "Mustafa", "Hasan", "Osman", "Kemal", "Murat", "Selim"]


def kucult(s):
    return s.replace("I", "ı").replace("İ", "i").lower()


def cumleler(satir):
    """Satırı cümlelere böler; "Dr. Seuss" gibi kısaltmalarda bölmez."""
    parca, bas = [], 0
    for m in CUMLE_SONU.finditer(satir):
        onceki = satir[bas:m.start()]
        if re.search(r"(?:^|[\s(\"“])" + KISALTMA + r"\.$", onceki):
            continue
        parca.append(satir[bas:m.end()])
        bas = m.end()
    parca.append(satir[bas:])
    # "... -Gazete "Yeni alıntı..." gibi, noktasız biten parçanın ardından açılan tırnak yeni cümledir
    son = []
    for p in parca:
        yer = p.rfind(' "')
        if p.count('"') % 2 and 0 < yer < len(p) - 2 and p[:yer].count('"') % 2 == 0:
            son += [p[: yer + 1], p[yer + 1 :]]
        else:
            son.append(p)
    return [p for p in son if p]


def bol(metin, sinir=260):
    """Çok uzun cümleyi noktalı virgül, iki nokta ya da virgülden böler: model uzun cümlenin sonunu atlayabiliyor."""
    if len(metin) <= sinir:
        return [metin]
    for ayrac in ("; ", ": ", " – ", ", "):
        yerler = [m.end() for m in re.finditer(re.escape(ayrac), metin) if 40 < m.end() < len(metin) - 40]
        if yerler:
            orta = min(yerler, key=lambda y: abs(y - len(metin) / 2))
            return bol(metin[:orta], sinir) + bol(metin[orta:], sinir)
    return [metin]


class Cevirmen:
    def __init__(self):
        import ctranslate2
        import sentencepiece

        self.kaynak = sentencepiece.SentencePieceProcessor(model_file=os.path.join(MODEL, "source.spm"))
        self.hedef = sentencepiece.SentencePieceProcessor(model_file=os.path.join(MODEL, "target.spm"))
        self.motor = ctranslate2.Translator(MODEL, device="cpu", compute_type="int8", inter_threads=1, intra_threads=int(os.environ.get("CEVIRI_ISLEMCI", "1")))

    def ham(self, liste, secenek=1):
        """secenek > 1 ise her metin için birden çok öneri döner: [[...], ...]"""
        if not liste:
            return []
        sonuc = self.motor.translate_batch([self.kaynak.encode(x, out_type=str) for x in liste], beam_size=max(5, secenek), num_hypotheses=secenek, max_batch_size=8, max_decoding_length=400, repetition_penalty=1.1, no_repeat_ngram_size=6)
        oneri = [[self.hedef.decode(h).strip() for h in r.hypotheses] for r in sonuc]
        return oneri if secenek > 1 else [o[0] for o in oneri]


def adlari_gizle(metin, adlar):
    """Özel adların yerine vekil ad koyar. Dönüş: (metin, {vekil: ad})"""
    yerine = {}
    for ad in sorted(adlar, key=len, reverse=True):
        kalip = re.compile(r"(?<![\w])" + re.escape(ad) + r"(?![\w])")
        if not kalip.search(metin):
            continue
        vekil = next((v for v in VEKIL if v not in yerine and v not in metin), None)
        if vekil is None:
            break
        metin = kalip.sub(vekil, metin)
        yerine[vekil] = adlar[ad]
    return metin, yerine


def tirnak(satir):
    """Düz tırnakları sırayla açılan ve kapanan tırnağa çevirir."""
    if satir.count('"') % 2:
        return satir
    acik = [False]

    def degis(_):
        acik[0] = not acik[0]
        return "“" if acik[0] else "”"

    return re.sub('"', degis, satir)


def cevir(metinler, adlar, cevirmen):
    isler, kalip = [], []  # isler: çevrilecek parçalar; kalip: metnin iskeleti
    buyuk = {a.replace("i", "İ").upper(): k.upper() for a, k in adlar.items()}

    for metin in metinler:
        iskelet = []
        metin = re.sub(r"[“”„«»]|‘‘|’’|''", '"', metin)
        for satir in re.split(r"(\r?\n)", metin):
            # Aynı satıra yazılmış "* madde * madde" listesi ayrı ayrı çevrilir
            for madde in re.split(r"(?=(?<=\s)[*•]\s)", satir):
                for cumle in cumleler(madde):
                    bas = BAS.match(cumle).group(1)
                    govde = cumle[len(bas):]
                    son = SON.search(govde).group(1)
                    govde = govde[: len(govde) - len(son)] if son else govde
                    if govde.count('"') % 2 and bas.endswith('"'):  # tırnak cümlenin içinde kapanıyor
                        bas, govde = bas[:-1], '"' + govde
                    elif govde.count('"') % 2 and son.startswith('"'):
                        govde, son = govde + '"', son[1:]
                    if not HARF.search(govde):
                        iskelet.append(cumle)
                        continue
                    harfler = HARF.findall(govde)
                    bagir = len(harfler) > 3 and sum(h.isupper() for h in harfler) > 0.8 * len(harfler)
                    parcalar = []
                    for p in bol(govde):
                        if bagir:
                            p, yerine = adlari_gizle(p, buyuk)
                            p = kucult(p)
                            for v in yerine:
                                p = re.sub(r"\b" + kucult(v) + r"\b", v, p)
                            p = p[:1].replace("i", "İ").upper() + p[1:]
                        else:
                            p, yerine = adlari_gizle(p, adlar)
                        isler.append((p, yerine))
                        parcalar.append(len(isler) - 1)
                    iskelet.append((bas, parcalar, son, bagir, govde.endswith(("…", "..."))))
        kalip.append(iskelet)

    sonuclar = [None] * len(isler)
    for i, cikti in enumerate(cevirmen.ham([p for p, _ in isler])):
        sonuclar[i] = cikti

    # Sonu atlanmış ya da tekrara düşmüş çeviriler daha küçük parçalarla yeniden denenir
    for i, (p, _) in enumerate(isler):
        kelime, uzun = len(p.split()), len(sonuclar[i])
        if kelime > 8 and (uzun < 0.55 * len(p) or uzun > 2.6 * len(p)):
            kucuk = bol(p, max(60, len(p) // 2))
            if len(kucuk) > 1:
                yeni = " ".join(cevirmen.ham(kucuk))
                if abs(len(yeni) - 1.05 * len(p)) < abs(uzun - 1.05 * len(p)):
                    sonuclar[i] = yeni

    # Uygunsuz sözcük çıkan yerde modelin öteki önerilerine bakılır; temizi yoksa metin çevrilmemiş sayılır
    kotu = [i for i, s in enumerate(sonuclar) if UYGUNSUZ.search(s)]
    for i, oneriler in zip(kotu, cevirmen.ham([isler[i][0] for i in kotu], 8)):
        sonuclar[i] = next((o for o in oneriler if not UYGUNSUZ.search(o)), None)

    for i, (p, yerine) in enumerate(isler):
        if sonuclar[i] is None:
            continue
        for vekil, ad in yerine.items():
            sonuclar[i] = re.sub(r"\b" + vekil + r"\b", lambda _: ad, sonuclar[i])

    cikis = []
    for iskelet in kalip:
        if any(sonuclar[n] is None for p in iskelet if not isinstance(p, str) for n in p[1]):
            cikis.append(None)
            continue
        metin = ""
        for parca in iskelet:
            if isinstance(parca, str):
                metin += parca
                continue
            bas, nolar, son, bagir, uc_nokta = parca
            cumle = " ".join(sonuclar[n] for n in nolar)
            cumle = re.sub(r"[“”]|''|‘‘|’’", '"', cumle)
            if uc_nokta:
                cumle = re.sub(r"[.…\s]+$", "", cumle) + "…"
            if '"' in bas or '"' in son:
                cumle = cumle.strip('"').strip()
            elif cumle.count('"') % 2:
                cumle = cumle.replace('"', "")
            metin += bas + (cumle.upper() if bagir else cumle) + son
        cikis.append("".join(tirnak(s) for s in re.split(r"(\r?\n)", metin)))
    return cikis


def main():
    istek = json.loads(sys.stdin.buffer.read().decode("utf-8"))
    metinler = [str(m) for m in istek["metinler"]]
    cevap = {"metinler": cevir(metinler, {str(k): str(v) for k, v in (istek.get("adlar") or {}).items() if str(k).strip()}, Cevirmen())}
    sys.stdout.buffer.write(json.dumps(cevap, ensure_ascii=False).encode("utf-8"))


if __name__ == "__main__":
    main()
