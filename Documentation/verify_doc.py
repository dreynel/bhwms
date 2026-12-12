# -*- coding: utf-8 -*-
import docx
import os

target = 'Documentation/BHWMS_Capstone_Manuscript_Chapters_1-3_Updated.docx'
if not os.path.exists(target):
    target = 'Documentation/BHWMS_Capstone_Manuscript_Chapters_1-3.docx'

print(f"Verifying: {target}")
doc = docx.Document(target)
print('Paragraphs:', len(doc.paragraphs))
print('Tables:', len(doc.tables))
print('Sections:', len(doc.sections))
s = doc.sections[0]
print(f'Margins: Left={s.left_margin.inches} in, Right={s.right_margin.inches} in, Top={s.top_margin.inches} in, Bottom={s.bottom_margin.inches} in')

full_text = ' '.join([p.text for p in doc.paragraphs])
for t in doc.tables:
    for row in t.rows:
        for c in row.cells:
            full_text += ' ' + c.text

has_purok = 'purok' in full_text.lower()
has_ra = 'republic act' in full_text.lower() or 'ra 7160' in full_text.lower() or 'ra 7883' in full_text.lower()
has_em = '—' in full_text
has_en = '–' in full_text

print(f"Contains 'purok': {has_purok}")
print(f"Contains 'Republic Act': {has_ra}")
print(f"Contains em-dash: {has_em}")
print(f"Contains en-dash: {has_en}")

zones = [
    'Zone 1 (Sitio Turil)',
    'Zone 2 (Sitio Ubos)',
    'Zone 3 (Sitio Takas)',
    'Zone 4 (Sitio Bangga)',
    'Zone 5 (Sitio Kakugnan)',
    'Zone 6 (Sitio Kigyan)',
    'Zone 7 (Sitio Kanyugan)',
]

for z in zones:
    present = z in full_text
    print(f"  {z}: {'FOUND' if present else 'MISSING'}")

print("\nVerification Complete!")
