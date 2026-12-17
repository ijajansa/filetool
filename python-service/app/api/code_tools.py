from fastapi import APIRouter, Depends, HTTPException
from pydantic import BaseModel, Field

from app.code.formatting import format_code
from app.core.operations import trusted_request


router = APIRouter(prefix="/api/code-tools", dependencies=[Depends(trusted_request)])
SUPPORTED_TASKS = {
    "json_formatter",
    "json_minifier",
    "xml_formatter",
    "xml_minifier",
    "html_formatter",
    "html_minifier",
    "css_formatter",
    "css_minifier",
    "javascript_formatter",
    "javascript_minifier",
}


class CodeInput(BaseModel):
    content: str = Field(min_length=1, max_length=500_000)


@router.post("/{task}")
def process_code(task: str, payload: CodeInput):
    if task not in SUPPORTED_TASKS:
        raise HTTPException(status_code=404, detail="Unsupported code formatting operation.")
    try:
        result = format_code(task, payload.content)
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error)) from error
    except Exception as error:
        raise HTTPException(status_code=422, detail="The input could not be formatted. Check its syntax and try again.") from error

    return {"success": True, **result}
