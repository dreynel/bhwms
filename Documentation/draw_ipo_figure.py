# -*- coding: utf-8 -*-
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.patches as patches

def draw_ipo_diagram(output_path):
    # Designed at 6.2 x 4.8 inches to match 1:1 bond paper printable width (6.0 in)
    # This prevents Word from shrinking text, making letters large and clear when printed.
    fig, ax = plt.subplots(figsize=(6.2, 4.8), dpi=300)
    ax.set_xlim(0, 62)
    ax.set_ylim(0, 48)
    ax.axis('off')

    font_family = 'Times New Roman'
    box_w = 16.5
    box_h = 32.0
    box_y = 12.8
    header_h = 5.0

    x_in = 2.0
    x_pr = 22.75
    x_out = 43.5

    # 1. INPUT BOX
    rect_in = patches.FancyBboxPatch(
        (x_in, box_y), box_w, box_h,
        boxstyle="round,pad=0.0,rounding_size=0.4",
        facecolor="#FFFFFF", edgecolor="#000000", linewidth=1.6
    )
    ax.add_patch(rect_in)
    rect_in_hdr = patches.FancyBboxPatch(
        (x_in, box_y + box_h - header_h), box_w, header_h,
        boxstyle="round,pad=0.0,rounding_size=0.4",
        facecolor="#EDEDED", edgecolor="#000000", linewidth=1.3
    )
    ax.add_patch(rect_in_hdr)
    ax.text(x_in + box_w/2, box_y + box_h - header_h/2, "INPUT",
            ha='center', va='center', fontfamily=font_family, fontsize=12, fontweight='bold')

    input_text = (
        "• User accounts & roles\n\n"
        "• Household & resident data\n\n"
        "• Zone & sitio info (1-7)\n\n"
        "• Health station notices\n\n"
        "• Resident visit requests\n\n"
        "• Field visit schedules\n\n"
        "• Household & device GPS\n\n"
        "• Maternal & child entries"
    )
    ax.text(x_in + 0.8, box_y + box_h - header_h - 1.2, input_text,
            ha='left', va='top', fontfamily=font_family, fontsize=8.8, linespacing=1.0)

    # 2. PROCESS BOX
    rect_pr = patches.FancyBboxPatch(
        (x_pr, box_y), box_w, box_h,
        boxstyle="round,pad=0.0,rounding_size=0.4",
        facecolor="#FFFFFF", edgecolor="#000000", linewidth=1.6
    )
    ax.add_patch(rect_pr)
    rect_pr_hdr = patches.FancyBboxPatch(
        (x_pr, box_y + box_h - header_h), box_w, header_h,
        boxstyle="round,pad=0.0,rounding_size=0.4",
        facecolor="#EDEDED", edgecolor="#000000", linewidth=1.3
    )
    ax.add_patch(rect_pr_hdr)
    ax.text(x_pr + box_w/2, box_y + box_h - header_h/2, "PROCESS",
            ha='center', va='center', fontfamily=font_family, fontsize=12, fontweight='bold')

    process_text = (
        "• Household & resident\n"
        "   record management\n\n"
        "• Role-based authentication\n\n"
        "• Resident portal requests\n\n"
        "• Field visit scheduling &\n"
        "   tracking management\n\n"
        "• Location proximity check\n\n"
        "• Digitized maternal & child\n"
        "   health form processing\n\n"
        "• Automated summary reports"
    )
    ax.text(x_pr + 0.8, box_y + box_h - header_h - 1.2, process_text,
            ha='left', va='top', fontfamily=font_family, fontsize=8.6, linespacing=1.0)

    # 3. OUTPUT BOX (Only the name of the system)
    rect_out = patches.FancyBboxPatch(
        (x_out, box_y), box_w, box_h,
        boxstyle="round,pad=0.0,rounding_size=0.4",
        facecolor="#FFFFFF", edgecolor="#000000", linewidth=1.6
    )
    ax.add_patch(rect_out)
    rect_out_hdr = patches.FancyBboxPatch(
        (x_out, box_y + box_h - header_h), box_w, header_h,
        boxstyle="round,pad=0.0,rounding_size=0.4",
        facecolor="#EDEDED", edgecolor="#000000", linewidth=1.3
    )
    ax.add_patch(rect_out_hdr)
    ax.text(x_out + box_w/2, box_y + box_h - header_h/2, "OUTPUT",
            ha='center', va='center', fontfamily=font_family, fontsize=12, fontweight='bold')

    output_text = "BARANGAY\nHEALTH WORKER\nMANAGEMENT\nSYSTEM\n\n(BHWMS)"
    ax.text(x_out + box_w/2, box_y + (box_h - header_h)/2, output_text,
            ha='center', va='center', fontfamily=font_family, fontsize=11, fontweight='bold', linespacing=1.25)

    # Straight horizontal arrows between standup boxes
    ax.annotate('', xy=(x_pr, box_y + box_h/2), xytext=(x_in + box_w, box_y + box_h/2),
                arrowprops=dict(arrowstyle="->", color="black", lw=1.8))
    ax.annotate('', xy=(x_out, box_y + box_h/2), xytext=(x_pr + box_w, box_y + box_h/2),
                arrowprops=dict(arrowstyle="->", color="black", lw=1.8))

    # 4. SYSTEM'S EVALUATION BOX (Centered below)
    eval_w = 34.0
    eval_h = 6.2
    eval_x = (62 - eval_w)/2
    eval_y = 2.5
    rect_eval = patches.FancyBboxPatch(
        (eval_x, eval_y), eval_w, eval_h,
        boxstyle="round,pad=0.0,rounding_size=0.4",
        facecolor="#F5F5F5", edgecolor="#000000", linewidth=1.6
    )
    ax.add_patch(rect_eval)
    ax.text(eval_x + eval_w/2, eval_y + eval_h/2,
            "SYSTEM'S EVALUATION\n(ISO/IEC 25010 Quality Standards)",
            ha='center', va='center', fontfamily=font_family, fontsize=10.5, fontweight='bold', linespacing=1.15)

    # Straight non-diagonal lines (orthogonal right angles)
    x_out_mid = x_out + box_w/2
    y_eval_mid = eval_y + eval_h/2
    x_in_mid = x_in + box_w/2

    ax.plot([x_out_mid, x_out_mid], [box_y, y_eval_mid], color="black", lw=1.5, linestyle="--")
    ax.plot([x_out_mid, eval_x + eval_w], [y_eval_mid, y_eval_mid], color="black", lw=1.5, linestyle="--")
    ax.plot([eval_x, x_in_mid], [y_eval_mid, y_eval_mid], color="black", lw=1.5, linestyle="--")
    ax.annotate('', xy=(x_in_mid, box_y), xytext=(x_in_mid, y_eval_mid),
                arrowprops=dict(arrowstyle="->", color="black", lw=1.5, linestyle="--"))

    plt.tight_layout()
    plt.savefig(output_path, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated bond-paper visible IPO diagram: {output_path}")

if __name__ == "__main__":
    draw_ipo_diagram("Documentation/figures/figure1_ipo.png")
