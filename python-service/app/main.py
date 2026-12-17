from fastapi import Depends, FastAPI

from app.api.image import router as image_router
from app.api.pdf import router as pdf_router
from app.api.code_tools import router as code_tools_router
from app.core.operations import router as operations_router, trusted_request

app = FastAPI(
    title="fileTool Processing API",
    description="PDF, image, and code processing service",
    version="1.0.0"
)

app.include_router(pdf_router)
app.include_router(image_router)
app.include_router(code_tools_router)
app.include_router(operations_router, dependencies=[Depends(trusted_request)])


@app.get("/")
def home():
    return {
        "success": True,
        "message": "Welcome to fileTool Processing API"
    }


@app.get("/health")
def health():
    return {
        "success": True,
        "service": "fileTool Python Engine",
        "status": "running"
    }
