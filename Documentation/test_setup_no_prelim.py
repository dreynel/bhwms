# -*- coding: utf-8 -*-
import docx
from docx.shared import Inches, Pt
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import parse_xml

doc = docx.Document('Documentation/Capstone_Manuscript_Template_Ch1-3.docx')
body = doc._body._element

# Remove all paragraph and table elements
for elem in list(body):
    if elem.tag.endswith('p') or elem.tag.endswith('tbl'):
        body.remove(elem)

s = doc.sections[0]
s.top_margin = Inches(1.0)
s.bottom_margin = Inches(1.0)
s.left_margin = Inches(1.5)
s.right_margin = Inches(1.0)

# Setup header for right-aligned page number
hdr = s.header
for p in hdr.paragraphs:
    p.text = ''
p_hdr = hdr.paragraphs[0]
p_hdr.alignment = WD_ALIGN_PARAGRAPH.RIGHT

field_xml = (
    '<w:r xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
    '  <w:rPr>'
    '    <w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/>'
    '    <w:sz w:val="24"/>'
    '  </w:rPr>'
    '  <w:fldChar w:fldCharType="begin"/>'
    '  <w:instrText xml:space="preserve">PAGE</w:instrText>'
    '  <w:fldChar w:fldCharType="separate"/>'
    '  <w:fldChar w:fldCharType="end"/>'
    '</w:r>'
)
p_hdr._p.append(parse_xml(field_xml))

# Clear footer
ftr = s.footer
for p in ftr.paragraphs:
    p.text = ''

print("Sections count:", len(doc.sections))
p_test = doc.add_paragraph("Chapter I\nINTRODUCTION", style='Heading 1')
doc.save("Documentation/test_no_prelim.docx")
print("Saved test_no_prelim.docx successfully")

