import hmac
from typing import Optional
from fastapi import Depends, Header, HTTPException, status

from app.core.config import Settings, get_settings


def verify_internal_api_key(
    x_internal_api_key: Optional[str] = Header(default=None, alias="X-Internal-Api-Key"),
    settings: Settings = Depends(get_settings),
) -> str:
    if not x_internal_api_key or not settings.internal_api_key:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Unauthorized internal API access.",
        )

    if not hmac.compare_digest(x_internal_api_key.encode("utf-8"), settings.internal_api_key.encode("utf-8")):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Unauthorized internal API access.",
        )

    return "authenticated"
