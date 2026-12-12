# -*- coding: utf-8 -*-
"""
Script to update all occurrences of 'Poblacion' to 'Pasil' across the BHWMS codebase.
"""
import os
import re

TARGET_DIR = os.path.dirname(os.path.abspath(__file__))

# Files/extensions to inspect
EXTENSIONS = ('.php', '.sql', '.md', '.py', '.bat', '.json', '.html', '.txt')

EXCLUDE_DIRS = {'.git', '.gemini', 'vendor', 'node_modules', '.idea', '.vscode'}

def update_content(text):
    original = text
    # 1. Exact uppercase
    text = text.replace('BARANGAY POBLACION', 'BARANGAY PASIL')
    text = text.replace('BRGY. POBLACION', 'BRGY. PASIL')
    text = text.replace('BRGY POBLACION', 'BRGY PASIL')
    text = text.replace('POBLACION', 'PASIL')

    # 2. Household ID code: HH-POB- -> HH-PAS-
    text = text.replace('HH-POB-', 'HH-PAS-')
    text = text.replace('HH_POB_', 'HH_PAS_')

    # 3. Title case
    text = text.replace('Barangay Poblacion', 'Barangay Pasil')
    text = text.replace('Brgy. Poblacion', 'Brgy. Pasil')
    text = text.replace('Brgy Poblacion', 'Brgy Pasil')
    text = text.replace('Poblacion', 'Pasil')

    # 4. Lowercase
    text = text.replace('barangay poblacion', 'barangay pasil')
    text = text.replace('brgy. poblacion', 'brgy. pasil')
    text = text.replace('poblacion', 'pasil')

    return text, text != original

def main():
    modified_files = []
    total_replacements = 0

    for root, dirs, files in os.walk(TARGET_DIR):
        dirs[:] = [d for d in dirs if d not in EXCLUDE_DIRS]
        for f in files:
            if f == os.path.basename(__file__):
                continue
            if f.endswith(EXTENSIONS):
                file_path = os.path.join(root, f)
                try:
                    with open(file_path, 'r', encoding='utf-8', errors='ignore') as fp:
                        content = fp.read()
                    
                    new_content, changed = update_content(content)
                    if changed:
                        with open(file_path, 'w', encoding='utf-8') as fp:
                            fp.write(new_content)
                        rel_path = os.path.relpath(file_path, TARGET_DIR)
                        modified_files.append(rel_path)
                        print(f"Updated: {rel_path}")
                except Exception as e:
                    print(f"Error processing {file_path}: {e}")

    print("\n" + "="*60)
    print(f"Total files updated: {len(modified_files)}")
    print("="*60)

if __name__ == '__main__':
    main()
