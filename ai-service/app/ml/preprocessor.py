import re
from typing import FrozenSet

# Light Indonesian stopwords; intentionally EXCLUDES negation words
# (tidak, belum, gagal, bukan, jangan, tanpa, kurang) and urgency/sentiment terms.
INDONESIAN_STOPWORDS: FrozenSet[str] = frozenset(
    {
        "yang",
        "dan",
        "di",
        "ke",
        "dari",
        "pada",
        "untuk",
        "dengan",
        "ini",
        "itu",
        "atau",
        "juga",
        "adalah",
        "sebagai",
        "oleh",
        "dalam",
        "karena",
        "agar",
        "supaya",
        "saya",
        "aku",
        "kami",
        "kita",
        "anda",
        "mereka",
        "dia",
        "nya",
        "tersebut",
        "bahwa",
        "tetapi",
        "namun",
        "tapi",
        "jadi",
        "sudah",
        "telah",
        "akan",
        "sedang",
        "masih",
        "saja",
        "pun",
        "lah",
        "kah",
        "para",
        "bagi",
        "secara",
        "saat",
        "ketika",
        "mohon",
        "tolong",
        "halo",
        "min",
        "admin",
    }
)

URL_PATTERN = re.compile(r"(https?://\S+|www\.\S+)", re.IGNORECASE)
EMAIL_PATTERN = re.compile(r"\b[\w.+-]+@[\w-]+\.[\w.-]+\b", re.IGNORECASE)
HTML_TAG_PATTERN = re.compile(r"<[^>]+>")
NON_ALNUM_PATTERN = re.compile(r"[^a-z0-9\s]")
WHITESPACE_PATTERN = re.compile(r"\s+")


def preprocess_text(text: str) -> str:
    if not text:
        return ""

    cleaned = text.lower()
    cleaned = URL_PATTERN.sub(" ", cleaned)
    cleaned = EMAIL_PATTERN.sub(" ", cleaned)
    cleaned = HTML_TAG_PATTERN.sub(" ", cleaned)
    cleaned = NON_ALNUM_PATTERN.sub(" ", cleaned)
    cleaned = WHITESPACE_PATTERN.sub(" ", cleaned).strip()

    tokens = [tok for tok in cleaned.split(" ") if len(tok) > 1 and tok not in INDONESIAN_STOPWORDS]
    return " ".join(tokens)


def combine_ticket_text(subject: str, message: str) -> str:
    return f"{subject.strip()} {message.strip()}".strip()
