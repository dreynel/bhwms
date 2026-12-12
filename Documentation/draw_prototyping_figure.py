# -*- coding: utf-8 -*-
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.patches as patches

def draw_prototyping_model(output_png, output_svg=None):
    # Designed at 10.5 x 6.8 inches for crisp bond paper printing (300 DPI)
    fig, ax = plt.subplots(figsize=(10.5, 6.8), dpi=300)
    ax.set_xlim(0, 105)
    ax.set_ylim(0, 68)
    ax.axis('off')

    font_family = 'Times New Roman'
    fig.patch.set_facecolor('#FFFFFF')

    # Main outer banner
    banner = patches.FancyBboxPatch(
        (3, 59), 99, 6.5, boxstyle="round,pad=0.2,rounding_size=0.8",
        facecolor="#2C3E50", edgecolor="#1A252F", lw=1.2
    )
    ax.add_patch(banner)
    ax.text(52.5, 62.2, "PROTOTYPING SOFTWARE DEVELOPMENT LIFE CYCLE (SDLC) MODEL",
            ha='center', va='center', fontfamily=font_family, fontsize=12.5, fontweight='bold', color="#FFFFFF")

    # =========================================================================
    # PHASE CARDS CONFIGURATION
    # =========================================================================
    # Card dimension
    cw = 21.0
    ch = 14.5

    phases = [
        # (id, title, x, y, bg_color, border_color, badge_color, bullets)
        (
            1, "1. Requirements\nGathering",
            5, 41, "#EBF5FB", "#2980B9", "#2980B9",
            ["• Interview Punong Brgy & BHWs", "• Review paper logbooks", "• Identify manual health issues"]
        ),
        (
            2, "2. Quick Design",
            30, 41, "#E8F8F5", "#16A085", "#16A085",
            ["• Screen mockups & layouts", "• Database schema planning", "• Define user roles & routes"]
        ),
        (
            3, "3. Prototype\nDevelopment",
            55, 41, "#FEF9E7", "#D4AC0D", "#D4AC0D",
            ["• Build Native PHP (SPA) code", "• Household & resident modules", "• Basic visit schedule screen"]
        ),
        (
            4, "4. User Evaluation",
            80, 41, "#FDF2E9", "#E67E22", "#E67E22",
            ["• Hands-on demo with BHWs", "• Gather usability feedback", "• Identify missing features"]
        ),
        (
            5, "5. Prototype\nRefinement",
            55, 17, "#F5EEF8", "#8E44AD", "#8E44AD",
            ["• Integrate GPS location capture", "• Add Haversine distance check", "• Digitize maternal & child forms"]
        ),
        (
            6, "6. System Testing",
            30, 17, "#EAFAF1", "#27AE60", "#27AE60",
            ["• Test database constraints", "• Verify GPS accuracy bounds", "• Test report generation & print"]
        ),
        (
            7, "7. Deployment &\nMaintenance",
            5, 17, "#EAECEE", "#2C3E50", "#2C3E50",
            ["• Install on Health Center LAN", "• Train barangay health workers", "• Conduct ISO 25010 evaluation"]
        ),
    ]

    for pid, title, px, py, bg_col, bdr_col, bdg_col, bullets in phases:
        # Card background
        card = patches.FancyBboxPatch(
            (px, py), cw, ch, boxstyle="round,pad=0.3,rounding_size=0.6",
            facecolor=bg_col, edgecolor=bdr_col, lw=1.5
        )
        ax.add_patch(card)

        # Header badge circle
        badge = patches.Circle((px + 2.8, py + ch - 2.8), 1.6, facecolor=bdg_col, edgecolor="#FFFFFF", lw=1.0)
        ax.add_patch(badge)
        ax.text(px + 2.8, py + ch - 2.8, str(pid), ha='center', va='center',
                fontfamily=font_family, fontsize=10, fontweight='bold', color="#FFFFFF")

        # Card Title
        ax.text(px + 5.2, py + ch - 2.8, title, ha='left', va='center',
                fontfamily=font_family, fontsize=9.2, fontweight='bold', color="#2C3E50", linespacing=1.1)

        # Divider line
        ax.plot([px + 1.2, px + cw - 1.2], [py + ch - 5.5, py + ch - 5.5], color=bdr_col, lw=0.8, alpha=0.5)

        # Bullets
        bullet_text = "\n".join(bullets)
        ax.text(px + 1.5, py + ch - 6.6, bullet_text, ha='left', va='top',
                fontfamily=font_family, fontsize=8.0, color="#34495E", linespacing=1.35)

    # =========================================================================
    # FORWARD CONNECTIONS (Arrows)
    # =========================================================================
    # Phase 1 -> Phase 2
    ax.annotate('', xy=(30, 48.2), xytext=(26, 48.2),
                arrowprops=dict(arrowstyle="->", color="#2980B9", lw=2.2))

    # Phase 2 -> Phase 3
    ax.annotate('', xy=(55, 48.2), xytext=(51, 48.2),
                arrowprops=dict(arrowstyle="->", color="#16A085", lw=2.2))

    # Phase 3 -> Phase 4
    ax.annotate('', xy=(80, 48.2), xytext=(76, 48.2),
                arrowprops=dict(arrowstyle="->", color="#D4AC0D", lw=2.2))

    # Phase 4 down to Phase 5
    ax.annotate('', xy=(76, 24.2), xytext=(90, 41),
                arrowprops=dict(arrowstyle="->", color="#E67E22", lw=2.2, connectionstyle="angle,angleA=0,angleB=90,rad=5"))
    ax.text(92.5, 30.0, "User Comments\n& Feedback", ha='left', va='center',
            fontfamily=font_family, fontsize=8.5, fontweight='bold', color="#D35400")

    # ITERATION LOOP: Phase 5 back to Phase 3 (Curved upward arrow)
    ax.annotate('', xy=(65.5, 41), xytext=(65.5, 31.5),
                arrowprops=dict(arrowstyle="->", color="#C0392B", lw=2.5, linestyle="--"))
    ax.text(67.5, 36.2, "Iterative Loop\n(Revisions based on\nHealth Worker Input)", ha='left', va='center',
            fontfamily=font_family, fontsize=8.2, fontweight='bold', color="#C0392B")

    # Phase 5 -> Phase 6 (When Approved)
    ax.annotate('', xy=(51, 24.2), xytext=(55, 24.2),
                arrowprops=dict(arrowstyle="<-", color="#8E44AD", lw=2.2))
    ax.text(53.0, 27.5, "If Approved\nby Users", ha='center', va='center',
            fontfamily=font_family, fontsize=8.0, fontweight='bold', color="#8E44AD")

    # Phase 6 -> Phase 7
    ax.annotate('', xy=(26, 24.2), xytext=(30, 24.2),
                arrowprops=dict(arrowstyle="<-", color="#27AE60", lw=2.2))

    # Iteration Area Highlight Box
    loop_box = patches.FancyBboxPatch(
        (53.5, 14.5), 49, 43.5, boxstyle="round,pad=0.4,rounding_size=1.0",
        facecolor="none", edgecolor="#C0392B", lw=1.5, linestyle=":"
    )
    ax.add_patch(loop_box)
    ax.text(101.5, 16.5, "PROTOTYPING & EVALUATION LOOP", ha='right', va='center',
            fontfamily=font_family, fontsize=8.2, fontweight='bold', color="#C0392B")

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, bbox_inches='tight')
    plt.close()
    print(f"Generated clean modern Prototyping SDLC diagram: {output_png}")

if __name__ == "__main__":
    draw_prototyping_model("Documentation/figures/figure2_sdlc.png", "Documentation/figures/figure2_sdlc.svg")

