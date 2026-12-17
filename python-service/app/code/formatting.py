import json
from xml.dom import Node, minidom
from xml.sax.saxutils import quoteattr

from bs4 import BeautifulSoup
import cssbeautifier
import htmlmin
import jsbeautifier
import rcssmin
import rjsmin


def format_code(task: str, source: str) -> dict[str, object]:
    if task == "json_formatter":
        value = _parse_json(source)
        return {"output": json.dumps(value, ensure_ascii=False, indent=2), "valid": True}
    if task == "json_minifier":
        value = _parse_json(source)
        return {"output": json.dumps(value, ensure_ascii=False, separators=(",", ":")), "valid": True}
    if task == "xml_formatter":
        return {"output": _format_xml(source)}
    if task == "xml_minifier":
        return {"output": _minify_xml(source)}
    if task == "html_formatter":
        return {"output": BeautifulSoup(source, "html.parser").prettify(formatter="minimal")}
    if task == "html_minifier":
        return {
            "output": htmlmin.minify(
                source,
                remove_comments=True,
                remove_empty_space=True,
                reduce_boolean_attributes=True,
                keep_pre=True,
            )
        }
    if task == "css_formatter":
        return {"output": cssbeautifier.beautify(source)}
    if task == "css_minifier":
        return {"output": rcssmin.cssmin(source)}
    if task == "javascript_formatter":
        return {"output": jsbeautifier.beautify(source)}
    if task == "javascript_minifier":
        return {"output": rjsmin.jsmin(source)}
    raise ValueError("Unsupported code formatting operation.")


def _parse_json(source: str):
    try:
        return json.loads(source, parse_constant=_reject_json_constant)
    except json.JSONDecodeError as error:
        raise ValueError(f"Invalid JSON at line {error.lineno}, column {error.colno}: {error.msg}.") from error


def _reject_json_constant(value: str):
    raise ValueError(f"{value} is not a valid JSON value.")


def _parse_xml(source: str):
    if "<!DOCTYPE" in source.upper() or "<!ENTITY" in source.upper():
        raise ValueError("XML document type and entity declarations are not supported.")
    try:
        return minidom.parseString(source)
    except Exception as error:
        raise ValueError("Invalid XML. Check that tags are closed and the document has one root element.") from error


def _format_xml(source: str) -> str:
    document = _parse_xml(source)

    def serialize(node, depth: int = 0, preserve_space: bool = False) -> str:
        if node.nodeType != Node.ELEMENT_NODE:
            return node.toxml()

        space_mode = node.getAttribute("xml:space")
        if space_mode in {"default", "preserve"}:
            preserve_space = space_mode == "preserve"
        children = list(node.childNodes)
        has_elements = any(child.nodeType == Node.ELEMENT_NODE for child in children)
        text_nodes = [child for child in children if child.nodeType == Node.TEXT_NODE]
        element_only = has_elements and not preserve_space and all(not child.data.strip() for child in text_nodes)
        attributes = "".join(f" {attribute.name}={quoteattr(attribute.value)}" for attribute in node.attributes.values())
        opening = f"<{node.tagName}{attributes}"
        if not children:
            return opening + "/>"

        if element_only:
            content = [
                "  " * (depth + 1) + serialize(child, depth + 1, preserve_space)
                for child in children
                if child.nodeType != Node.TEXT_NODE or child.data.strip()
            ]
            return opening + ">\n" + "\n".join(content) + "\n" + "  " * depth + f"</{node.tagName}>"

        return opening + ">" + "".join(serialize(child, depth + 1, preserve_space) for child in children) + f"</{node.tagName}>"

    formatted = "\n".join(serialize(child) for child in document.childNodes)
    declaration = source.lstrip()
    if declaration.startswith("<?xml") and "?>" in declaration:
        declaration = declaration[:declaration.index("?>") + 2]
        formatted = declaration + "\n" + formatted

    return formatted


def _minify_xml(source: str) -> str:
    document = _parse_xml(source)
    def strip_indentation(element, preserve_space: bool = False) -> None:
        preserve_space = preserve_space or element.getAttribute("xml:space") == "preserve"
        children = list(element.childNodes)
        has_elements = any(child.nodeType == Node.ELEMENT_NODE for child in children)
        text_nodes = [child for child in children if child.nodeType == Node.TEXT_NODE]
        if has_elements and not preserve_space and all(not child.data.strip() for child in text_nodes):
            for child in text_nodes:
                element.removeChild(child)
                child.unlink()

        for child in list(element.childNodes):
            if child.nodeType == Node.ELEMENT_NODE:
                strip_indentation(child, preserve_space)

    strip_indentation(document.documentElement)
    output = document.toxml()
    if not source.lstrip().startswith("<?xml"):
        output = output.partition("?>")[2]

    return output
