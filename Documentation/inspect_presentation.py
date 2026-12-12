import pptx

prs = pptx.Presentation("Documentation/BHWMS_Capstone_Presentation.pptx")
with open("Documentation/presentation_dump.txt", "w", encoding="utf-8") as f:
    f.write(f"Total slides: {len(prs.slides)}\n")
    for idx, slide in enumerate(prs.slides):
        title = slide.shapes.title.text if slide.shapes.title and slide.shapes.title.text else "No Title"
        f.write(f"\n==================================================\n")
        f.write(f"SLIDE {idx+1}: {title}\n")
        f.write(f"==================================================\n")
        for s_idx, shape in enumerate(slide.shapes):
            if shape.has_text_frame:
                for p in shape.text_frame.paragraphs:
                    txt = p.text.strip()
                    if txt:
                        f.write(f"  [Text] {txt}\n")
            elif shape.has_table:
                f.write(f"  [Table: {len(shape.table.rows)} rows x {len(shape.table.columns)} cols]\n")
                for r in shape.table.rows:
                    row_txt = [c.text.strip().replace('\n', ' ') for c in r.cells]
                    f.write(f"    | {' | '.join(row_txt)} |\n")
            elif getattr(shape, "image", None):
                f.write(f"  [Picture shape: {shape.name}]\n")
            else:
                f.write(f"  [Shape: {shape.name}]\n")
print("Dumped successfully")

