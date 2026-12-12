# -*- coding: utf-8 -*-
"""
Generate Pure Black & White Academic UML Diagrams for BHWMS
Zero Text-Line Overlap Guarantee:
- All text labels positioned with clear spacing and white background padding (bbox)
- Fork and Join nodes designed with clean separate track header boxes
- Decision diamond labels [Yes] and [No] positioned with generous clearance
- Sequence diagram message labels equipped with white bounding boxes to prevent lifeline line collision
- Simplified, general wording (no jargon, 'Login' instead of 'unified login gateway')
- Calibrated for Short Bond Paper (8.5" x 11") Printing with large readable text
- High-resolution 300 DPI output
"""
import os
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.patches as patches

os.makedirs('Documentation/figures', exist_ok=True)
FONT = 'Times New Roman'

def draw_stick_actor(ax, x, y, label, scale=1.0):
    """Draw a classic standard UML stick figure in pure black and white."""
    r = 2.0 * scale
    # Head
    head = patches.Circle((x, y + 4.8 * scale), r, facecolor="#FFFFFF", edgecolor="#000000", lw=1.6)
    ax.add_patch(head)
    # Body
    ax.plot([x, x], [y + 2.8 * scale, y - 1.2 * scale], color="#000000", lw=1.8)
    # Arms
    ax.plot([x - 3.5 * scale, x + 3.5 * scale], [y + 1.5 * scale, y + 1.5 * scale], color="#000000", lw=1.8)
    # Left leg
    ax.plot([x, x - 2.8 * scale], [y - 1.2 * scale, y - 5.0 * scale], color="#000000", lw=1.8)
    # Right leg
    ax.plot([x, x + 2.8 * scale], [y - 1.2 * scale, y - 5.0 * scale], color="#000000", lw=1.8)
    # Label with safe margin
    ax.text(x, y - 7.5 * scale, label, ha='center', va='top', fontfamily=FONT, fontsize=10.5, fontweight='bold', color="#000000")


# =============================================================================
# 1. CONCEPTUAL FRAMEWORK (FIGURE 1: IPO MODEL - NO TEXT ON LINES)
# =============================================================================
def draw_ipo_bw(output_png):
    """
    Conceptual Framework: Input -> Process -> Output -> System Evaluation -> Input
    Solid arrow line connecting Output -> System Evaluation -> Input with NO text on lines.
    Zero line overlap.
    """
    fig, ax = plt.subplots(figsize=(6.8, 5.2), dpi=300)
    ax.set_xlim(0, 68)
    ax.set_ylim(0, 52)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Title
    ax.text(34, 50.2, "CONCEPTUAL FRAMEWORK (IPO MODEL)", ha='center', va='center',
            fontfamily=FONT, fontsize=12.0, fontweight='bold', color="#000000")

    # Three Main Boxes
    bw, bh = 18.0, 31.0
    by = 15.0
    hdr_h = 4.2

    boxes = [
        ("INPUT", 2.5, [
            "• User Account Information",
            "• Household Records",
            "• Resident Information",
            "• Area / Zone Assignments",
            "• Home Visit Schedules",
            "• Location Coordinates",
            "• Patient Vital Signs",
            "• Service Requests",
            "• Health Care Records"
        ]),
        ("PROCESS", 25.0, [
            "• User Login & Verification",
            "• Health Worker Area Assignment",
            "• Household Registration",
            "• Resident Profiling",
            "• Household Head Assignment",
            "• Service Request Processing",
            "• Visit Scheduling & Dispatch",
            "• Location Verification",
            "• Report Generation"
        ]),
        ("OUTPUT", 47.5, [
            "Barangay Health Worker\nManagement System (BHWMS)\n\n• Centralized Database\n• Resident Portal\n• Field Visit Tracker\n• Digital Health Records\n• Summary Reports"
        ])
    ]

    for title, bx, items in boxes:
        # Box frame
        ax.add_patch(patches.Rectangle((bx, by), bw, bh, facecolor="#FFFFFF", edgecolor="#000000", lw=1.6))
        # Header separator line
        ax.plot([bx, bx + bw], [by + bh - hdr_h, by + bh - hdr_h], color="#000000", lw=1.4)
        ax.text(bx + bw/2, by + bh - hdr_h/2, title, ha='center', va='center',
                fontfamily=FONT, fontsize=11.0, fontweight='bold', color="#000000")
        # Content
        content = "\n".join(items) if isinstance(items, list) else items
        ax.text(bx + 1.2, by + bh - hdr_h - 1.2, content, ha='left', va='top',
                fontfamily=FONT, fontsize=9.0, linespacing=1.2, color="#000000")

    # Solid Forward Arrows: Input -> Process -> Output
    ax.annotate("", xy=(25.0, by + bh/2), xytext=(20.5, by + bh/2),
                arrowprops=dict(arrowstyle="->", color="#000000", lw=1.8))
    ax.annotate("", xy=(47.5, by + bh/2), xytext=(43.0, by + bh/2),
                arrowprops=dict(arrowstyle="->", color="#000000", lw=1.8))

    # Bottom Box: SYSTEM EVALUATION
    eval_w, eval_h = 36.0, 7.5
    eval_x, eval_y = 16.0, 3.0
    ax.add_patch(patches.Rectangle((eval_x, eval_y), eval_w, eval_h, facecolor="#FFFFFF", edgecolor="#000000", lw=1.6))
    ax.text(eval_x + eval_w/2, eval_y + eval_h - 2.2, "SYSTEM EVALUATION",
            ha='center', va='center', fontfamily=FONT, fontsize=10.5, fontweight='bold', color="#000000")
    ax.text(eval_x + eval_w/2, eval_y + 2.2, "Software Quality Standards (ISO/IEC 25010)\nFunctional Suitability, Usability, Reliability, Security",
            ha='center', va='center', fontfamily=FONT, fontsize=8.5, color="#000000")

    # SOLID ARROW: OUTPUT -> SYSTEM EVALUATION (NO TEXT ON LINE)
    ax.plot([56.5, 56.5], [by, eval_y + eval_h/2], color="#000000", lw=1.8, linestyle='solid')
    ax.annotate("", xy=(eval_x + eval_w, eval_y + eval_h/2), xytext=(56.5, eval_y + eval_h/2),
                arrowprops=dict(arrowstyle="->", color="#000000", lw=1.8, linestyle='solid'))

    # SOLID ARROW: SYSTEM EVALUATION -> INPUT (NO TEXT ON LINE)
    ax.plot([eval_x, 11.5], [eval_y + eval_h/2, eval_y + eval_h/2], color="#000000", lw=1.8, linestyle='solid')
    ax.annotate("", xy=(11.5, by), xytext=(11.5, eval_y + eval_h/2),
                arrowprops=dict(arrowstyle="->", color="#000000", lw=1.8, linestyle='solid'))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")


# =============================================================================
# 2. SDLC PROTOTYPING MODEL (FIGURE 2)
# =============================================================================
def draw_sdlc_bw(output_png):
    """Prototyping SDLC with simple labels and zero text-line collisions."""
    fig, ax = plt.subplots(figsize=(6.8, 5.0), dpi=300)
    ax.set_xlim(0, 68)
    ax.set_ylim(0, 50)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(34, 48.0, "PROTOTYPING MODEL SDLC", ha='center', va='center',
            fontfamily=FONT, fontsize=12.0, fontweight='bold', color="#000000")

    phases = [
        ("1. Requirements\nGathering", 9.0, 36.0),
        ("2. Quick\nDesign", 25.5, 36.0),
        ("3. Prototype\nDevelopment", 42.5, 36.0),
        ("4. User\nEvaluation", 59.0, 36.0),
        ("5. Prototype\nRefinement", 59.0, 16.0),
        ("6. System\nTesting", 42.5, 16.0),
        ("7. Deployment &\nMaintenance", 18.0, 16.0),
    ]

    box_w, box_h = 13.5, 8.5
    for title, cx, cy in phases:
        w = 19.0 if "Deployment" in title else box_w
        rect = patches.FancyBboxPatch(
            (cx - w/2, cy - box_h/2), w, box_h,
            boxstyle="round,pad=0.2,rounding_size=0.6",
            facecolor="#FFFFFF", edgecolor="#000000", lw=1.5
        )
        ax.add_patch(rect)
        ax.text(cx, cy, title, ha='center', va='center', fontfamily=FONT,
                fontsize=9.5, fontweight='bold', color="#000000")

    # Top row connections
    ax.annotate("", xy=(18.7, 36.0), xytext=(15.8, 36.0), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.6))
    ax.annotate("", xy=(35.7, 36.0), xytext=(32.3, 36.0), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.6))
    ax.annotate("", xy=(52.2, 36.0), xytext=(49.3, 36.0), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.6))

    # Evaluation down to Refinement
    ax.annotate("", xy=(59.0, 20.3), xytext=(59.0, 31.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.6))
    ax.text(60.8, 26.0, "Feedback", ha='left', va='center', fontfamily=FONT, fontsize=8.5, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # Refinement back to Quick Design (Loop)
    ax.plot([59.0, 25.5], [11.7, 11.7], color="#000000", lw=1.5, linestyle="--")
    ax.plot([25.5, 25.5], [11.7, 31.7], color="#000000", lw=1.5, linestyle="--")
    ax.annotate("", xy=(25.5, 31.7), xytext=(25.5, 29.0), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))
    ax.text(38.0, 9.5, "Revision Loop", ha='center', va='top', fontfamily=FONT, fontsize=8.5, fontstyle='italic',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # Refinement to System Testing
    ax.annotate("", xy=(49.3, 16.0), xytext=(52.2, 16.0), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.6))
    ax.text(50.8, 17.8, "Approved", ha='center', va='bottom', fontfamily=FONT, fontsize=8.0, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # System Testing to Deployment
    ax.annotate("", xy=(27.6, 16.0), xytext=(35.7, 16.0), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.6))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")


# =============================================================================
# 3. USE CASE DIAGRAMS (ZERO OVERLAP - 1 ACTOR PER DIAGRAM)
# =============================================================================
def draw_usecase_short_bond(output_png, actor_name, boundary_title, use_cases):
    """Use case diagram with safe margins and zero line overlap."""
    fig, ax = plt.subplots(figsize=(6.8, 5.6), dpi=300)
    ax.set_xlim(0, 68)
    ax.set_ylim(0, 56)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # System Boundary Box
    bx, by, bw, bh = 19.5, 3.5, 46.5, 49.0
    rect_box = patches.Rectangle((bx, by), bw, bh, facecolor="#FFFFFF", edgecolor="#000000", lw=1.6)
    ax.add_patch(rect_box)
    ax.text(bx + bw/2, by + bh - 2.5, boundary_title, ha='center', va='center',
            fontfamily=FONT, fontsize=11.0, fontweight='bold', color="#000000")

    # Single Actor positioned on left
    actor_y = 28.0
    draw_stick_actor(ax, 9.5, actor_y, actor_name, scale=1.0)

    # Position use case ovals vertically
    n = len(use_cases)
    start_y = 44.0
    avail_h = 36.0
    spacing = avail_h / max(n - 1, 1)

    oval_w, oval_h = 36.0, 5.2
    for i, title in enumerate(use_cases):
        cy = start_y - (i * spacing)
        cx = bx + bw/2
        ellipse = patches.Ellipse((cx, cy), oval_w, oval_h, facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
        ax.add_patch(ellipse)
        ax.text(cx, cy, title, ha='center', va='center', fontfamily=FONT,
                fontsize=9.5, color="#000000")
        # Solid Association Line (Stops exactly at the oval boundary)
        ax.plot([13.0, cx - oval_w/2], [actor_y + 1.5, cy], color="#000000", lw=1.2)

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")


# =============================================================================
# 4. ACTIVITY DIAGRAMS (ZERO TEXT-LINE OVERLAP - CLEAN TRACK HEADERS & FORK/JOIN)
# =============================================================================

def draw_activity_admin_detailed(output_png):
    """Activity Diagram for Administrator with zero text-line collisions."""
    fig, ax = plt.subplots(figsize=(6.8, 10.5), dpi=300)
    ax.set_xlim(0, 68)
    ax.set_ylim(0, 105)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(34, 102.5, "ACTIVITY DIAGRAM: ADMINISTRATOR",
            ha='center', va='center', fontfamily=FONT, fontsize=11.0, fontweight='bold', color="#000000")

    # Start Node
    ax.add_patch(patches.Circle((34, 99.0), 1.5, facecolor="#000000", edgecolor="#000000"))

    def add_box(cx, cy, text, w, h=4.2):
        box = patches.FancyBboxPatch((cx - w/2, cy - h/2), w, h,
                                     boxstyle="round,pad=0.2,rounding_size=0.6",
                                     facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
        ax.add_patch(box)
        ax.text(cx, cy, text, ha='center', va='center', fontfamily=FONT, fontsize=9.0, fontweight='bold', color="#000000")

    # 1. Login
    add_box(34, 93.0, "1. Login", 46.0)
    ax.annotate("", xy=(34, 95.1), xytext=(34, 97.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # 2. Enter Username & Password
    add_box(34, 86.5, "2. Enter Username and Password", 46.0)
    ax.annotate("", xy=(34, 88.6), xytext=(34, 90.9), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # 3. Decision: Account Valid?
    dia_y = 79.2
    dia = patches.Polygon([[34, dia_y + 2.5], [42, dia_y], [34, dia_y - 2.5], [26, dia_y]],
                          facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
    ax.add_patch(dia)
    ax.text(34, dia_y, "Valid\nAccount?", ha='center', va='center', fontfamily=FONT, fontsize=8.5, fontweight='bold')
    ax.annotate("", xy=(34, dia_y + 2.5), xytext=(34, 84.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # Invalid Loop with safe text position
    ax.plot([42, 60], [dia_y, dia_y], color="#000000", lw=1.4)
    ax.plot([60, 60], [dia_y, 86.5], color="#000000", lw=1.4)
    ax.annotate("", xy=(57.0, 86.5), xytext=(60, 86.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.text(46.0, dia_y + 1.2, "[No: Retry]", ha='left', va='bottom', fontfamily=FONT, fontsize=8.0, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # Valid -> Dashboard
    add_box(34, 70.5, "3. Open Dashboard", 46.0)
    ax.annotate("", xy=(34, 72.6), xytext=(34, dia_y - 2.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))
    ax.text(35.5, dia_y - 3.8, "[Yes]", ha='left', va='center', fontfamily=FONT, fontsize=8.5, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # -------------------------------------------------------------------------
    # FORK NODE
    # -------------------------------------------------------------------------
    fork_y = 64.5
    ax.add_patch(patches.Rectangle((7.0, fork_y - 0.7), 54.0, 1.4, facecolor="#000000", edgecolor="#000000"))
    ax.annotate("", xy=(34, fork_y + 0.7), xytext=(34, 68.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # Two Distinct Track Header Boxes (Arrows connect directly without cutting through text!)
    track1_hdr_y = 59.5
    track2_hdr_y = 59.5
    # Header 1 Box
    ax.add_patch(patches.Rectangle((7.0, track1_hdr_y - 1.5), 24.0, 3.0, facecolor="#FFFFFF", edgecolor="#000000", lw=1.0))
    ax.text(19.0, track1_hdr_y, "USER MANAGEMENT", ha='center', va='center', fontfamily=FONT, fontsize=8.2, fontweight='bold')
    ax.annotate("", xy=(19.0, track1_hdr_y + 1.5), xytext=(19.0, fork_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # Header 2 Box
    ax.add_patch(patches.Rectangle((37.0, track2_hdr_y - 1.5), 24.0, 3.0, facecolor="#FFFFFF", edgecolor="#000000", lw=1.0))
    ax.text(49.0, track2_hdr_y, "SETTINGS & REPORTS", ha='center', va='center', fontfamily=FONT, fontsize=8.2, fontweight='bold')
    ax.annotate("", xy=(49.0, track2_hdr_y + 1.5), xytext=(49.0, fork_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # TRACK 1 ACTIONS (LEFT)
    add_box(19.0, 52.5, "4a. Manage User Accounts\n(Add, Edit, Deactivate)", 26.0, 4.8)
    add_box(19.0, 44.0, "4b. Set User Roles and\nReset Passwords", 26.0, 4.8)
    add_box(19.0, 35.5, "4c. View System Activity\nand Security Logs", 26.0, 4.8)
    ax.annotate("", xy=(19.0, 54.9), xytext=(19.0, track1_hdr_y - 1.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(19.0, 46.4), xytext=(19.0, 50.1), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(19.0, 37.9), xytext=(19.0, 41.6), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # TRACK 2 ACTIONS (RIGHT)
    add_box(49.0, 52.5, "5a. Manage Barangay\nSettings and Location", 26.0, 4.8)
    add_box(49.0, 44.0, "5b. Backup and Restore\nSystem Data", 26.0, 4.8)
    add_box(49.0, 35.5, "5c. View Summary Reports\nand Health Statistics", 26.0, 4.8)
    ax.annotate("", xy=(49.0, 54.9), xytext=(49.0, track2_hdr_y - 1.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(49.0, 46.4), xytext=(49.0, 50.1), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(49.0, 37.9), xytext=(49.0, 41.6), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # -------------------------------------------------------------------------
    # JOIN NODE
    # -------------------------------------------------------------------------
    join_y = 28.5
    ax.add_patch(patches.Rectangle((7.0, join_y - 0.7), 54.0, 1.4, facecolor="#000000", edgecolor="#000000"))
    ax.plot([19.0, 19.0], [33.1, join_y + 0.7], color="#000000", lw=1.5)
    ax.plot([49.0, 49.0], [33.1, join_y + 0.7], color="#000000", lw=1.5)

    # Rejoined Flow
    add_box(34, 21.5, "6. Save Changes to Database", 46.0)
    ax.annotate("", xy=(34, 23.6), xytext=(34, join_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    add_box(34, 13.5, "7. Logout", 46.0)
    ax.annotate("", xy=(34, 15.6), xytext=(34, 19.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # End Node
    end_y = 5.5
    ax.annotate("", xy=(34, end_y + 1.8), xytext=(34, 11.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))
    ax.add_patch(patches.Circle((34, end_y), 1.8, facecolor="#FFFFFF", edgecolor="#000000", lw=1.6))
    ax.add_patch(patches.Circle((34, end_y), 1.1, facecolor="#000000", edgecolor="#000000"))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")


def draw_activity_secretary_detailed(output_png):
    """Activity Diagram for Barangay Secretary with zero text-line collisions."""
    fig, ax = plt.subplots(figsize=(6.8, 10.5), dpi=300)
    ax.set_xlim(0, 68)
    ax.set_ylim(0, 105)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(34, 102.5, "ACTIVITY DIAGRAM: BARANGAY SECRETARY",
            ha='center', va='center', fontfamily=FONT, fontsize=11.0, fontweight='bold', color="#000000")

    # Start Node
    ax.add_patch(patches.Circle((34, 99.0), 1.5, facecolor="#000000", edgecolor="#000000"))

    def add_box(cx, cy, text, w, h=4.2):
        box = patches.FancyBboxPatch((cx - w/2, cy - h/2), w, h,
                                     boxstyle="round,pad=0.2,rounding_size=0.6",
                                     facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
        ax.add_patch(box)
        ax.text(cx, cy, text, ha='center', va='center', fontfamily=FONT, fontsize=9.0, fontweight='bold', color="#000000")

    # 1. Login
    add_box(34, 93.0, "1. Login", 46.0)
    ax.annotate("", xy=(34, 95.1), xytext=(34, 97.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # 2. Enter Username & Password
    add_box(34, 86.5, "2. Enter Username and Password", 46.0)
    ax.annotate("", xy=(34, 88.6), xytext=(34, 90.9), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # 3. Decision: Account Valid?
    dia_y = 79.2
    dia = patches.Polygon([[34, dia_y + 2.5], [42, dia_y], [34, dia_y - 2.5], [26, dia_y]],
                          facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
    ax.add_patch(dia)
    ax.text(34, dia_y, "Valid\nAccount?", ha='center', va='center', fontfamily=FONT, fontsize=8.5, fontweight='bold')
    ax.annotate("", xy=(34, dia_y + 2.5), xytext=(34, 84.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # Invalid Loop with safe text position
    ax.plot([42, 60], [dia_y, dia_y], color="#000000", lw=1.4)
    ax.plot([60, 60], [dia_y, 86.5], color="#000000", lw=1.4)
    ax.annotate("", xy=(57.0, 86.5), xytext=(60, 86.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.text(46.0, dia_y + 1.2, "[No: Retry]", ha='left', va='bottom', fontfamily=FONT, fontsize=8.0, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # Valid -> Dashboard
    add_box(34, 70.5, "3. Open Dashboard and Map", 46.0)
    ax.annotate("", xy=(34, 72.6), xytext=(34, dia_y - 2.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))
    ax.text(35.5, dia_y - 3.8, "[Yes]", ha='left', va='center', fontfamily=FONT, fontsize=8.5, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # -------------------------------------------------------------------------
    # FORK NODE
    # -------------------------------------------------------------------------
    fork_y = 64.5
    ax.add_patch(patches.Rectangle((7.0, fork_y - 0.7), 54.0, 1.4, facecolor="#000000", edgecolor="#000000"))
    ax.annotate("", xy=(34, fork_y + 0.7), xytext=(34, 68.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # Track Header Boxes
    track1_hdr_y = 59.5
    track2_hdr_y = 59.5
    ax.add_patch(patches.Rectangle((7.0, track1_hdr_y - 1.5), 24.0, 3.0, facecolor="#FFFFFF", edgecolor="#000000", lw=1.0))
    ax.text(19.0, track1_hdr_y, "WORKERS & REQUESTS", ha='center', va='center', fontfamily=FONT, fontsize=8.2, fontweight='bold')
    ax.annotate("", xy=(19.0, track1_hdr_y + 1.5), xytext=(19.0, fork_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    ax.add_patch(patches.Rectangle((37.0, track2_hdr_y - 1.5), 24.0, 3.0, facecolor="#FFFFFF", edgecolor="#000000", lw=1.0))
    ax.text(49.0, track2_hdr_y, "RECORDS & SERVICES", ha='center', va='center', fontfamily=FONT, fontsize=8.2, fontweight='bold')
    ax.annotate("", xy=(49.0, track2_hdr_y + 1.5), xytext=(49.0, fork_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # TRACK 1 ACTIONS (LEFT)
    add_box(19.0, 52.5, "4a. Assign Health Workers\nto Assigned Areas", 26.0, 4.8)
    add_box(19.0, 44.0, "4b. Review Pending Resident\nService Requests", 26.0, 4.8)
    add_box(19.0, 35.5, "4c. Schedule and Assign\nHome Visits", 26.0, 4.8)
    ax.annotate("", xy=(19.0, 54.9), xytext=(19.0, track1_hdr_y - 1.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(19.0, 46.4), xytext=(19.0, 50.1), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(19.0, 37.9), xytext=(19.0, 41.6), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # TRACK 2 ACTIONS (RIGHT)
    add_box(49.0, 52.5, "5a. Review Household\nand Resident Records", 26.0, 4.8)
    add_box(49.0, 44.0, "5b. Post Health Service\nAnnouncements", 26.0, 4.8)
    add_box(49.0, 35.5, "5c. Generate and Print\nMonthly Reports", 26.0, 4.8)
    ax.annotate("", xy=(49.0, 54.9), xytext=(49.0, track2_hdr_y - 1.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(49.0, 46.4), xytext=(49.0, 50.1), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(49.0, 37.9), xytext=(49.0, 41.6), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # -------------------------------------------------------------------------
    # JOIN NODE
    # -------------------------------------------------------------------------
    join_y = 28.5
    ax.add_patch(patches.Rectangle((7.0, join_y - 0.7), 54.0, 1.4, facecolor="#000000", edgecolor="#000000"))
    ax.plot([19.0, 19.0], [33.1, join_y + 0.7], color="#000000", lw=1.5)
    ax.plot([49.0, 49.0], [33.1, join_y + 0.7], color="#000000", lw=1.5)

    # Rejoined Flow
    add_box(34, 21.5, "6. Save Changes to Database", 46.0)
    ax.annotate("", xy=(34, 23.6), xytext=(34, join_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    add_box(34, 13.5, "7. Logout", 46.0)
    ax.annotate("", xy=(34, 15.6), xytext=(34, 19.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # End Node
    end_y = 5.5
    ax.annotate("", xy=(34, end_y + 1.8), xytext=(34, 11.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))
    ax.add_patch(patches.Circle((34, end_y), 1.8, facecolor="#FFFFFF", edgecolor="#000000", lw=1.6))
    ax.add_patch(patches.Circle((34, end_y), 1.1, facecolor="#000000", edgecolor="#000000"))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")


def draw_activity_bhw_detailed(output_png):
    """Activity Diagram for Barangay Health Worker (BHW) with zero text-line collisions."""
    fig, ax = plt.subplots(figsize=(6.8, 10.5), dpi=300)
    ax.set_xlim(0, 68)
    ax.set_ylim(0, 105)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(34, 102.5, "ACTIVITY DIAGRAM: BARANGAY HEALTH WORKER (BHW)",
            ha='center', va='center', fontfamily=FONT, fontsize=10.5, fontweight='bold', color="#000000")

    # Start Node
    ax.add_patch(patches.Circle((34, 99.0), 1.5, facecolor="#000000", edgecolor="#000000"))

    def add_box(cx, cy, text, w, h=4.2):
        box = patches.FancyBboxPatch((cx - w/2, cy - h/2), w, h,
                                     boxstyle="round,pad=0.2,rounding_size=0.6",
                                     facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
        ax.add_patch(box)
        ax.text(cx, cy, text, ha='center', va='center', fontfamily=FONT, fontsize=9.0, fontweight='bold', color="#000000")

    # 1. Login
    add_box(34, 93.0, "1. Login", 46.0)
    ax.annotate("", xy=(34, 95.1), xytext=(34, 97.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # 2. Enter Username & Password
    add_box(34, 86.5, "2. Enter Username and Password", 46.0)
    ax.annotate("", xy=(34, 88.6), xytext=(34, 90.9), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # 3. Decision: Account Valid?
    dia_y = 79.2
    dia = patches.Polygon([[34, dia_y + 2.5], [42, dia_y], [34, dia_y - 2.5], [26, dia_y]],
                          facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
    ax.add_patch(dia)
    ax.text(34, dia_y, "Valid\nAccount?", ha='center', va='center', fontfamily=FONT, fontsize=8.5, fontweight='bold')
    ax.annotate("", xy=(34, dia_y + 2.5), xytext=(34, 84.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # Invalid Loop with safe text position
    ax.plot([42, 60], [dia_y, dia_y], color="#000000", lw=1.4)
    ax.plot([60, 60], [dia_y, 86.5], color="#000000", lw=1.4)
    ax.annotate("", xy=(57.0, 86.5), xytext=(60, 86.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.text(46.0, dia_y + 1.2, "[No: Retry]", ha='left', va='bottom', fontfamily=FONT, fontsize=8.0, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # Valid -> Dashboard
    add_box(34, 70.5, "3. Open Dashboard and Visit Schedule", 46.0)
    ax.annotate("", xy=(34, 72.6), xytext=(34, dia_y - 2.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))
    ax.text(35.5, dia_y - 3.8, "[Yes]", ha='left', va='center', fontfamily=FONT, fontsize=8.5, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # -------------------------------------------------------------------------
    # FORK NODE
    # -------------------------------------------------------------------------
    fork_y = 64.5
    ax.add_patch(patches.Rectangle((7.0, fork_y - 0.7), 54.0, 1.4, facecolor="#000000", edgecolor="#000000"))
    ax.annotate("", xy=(34, fork_y + 0.7), xytext=(34, 68.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # Track Header Boxes
    track1_hdr_y = 59.5
    track2_hdr_y = 59.5
    ax.add_patch(patches.Rectangle((7.0, track1_hdr_y - 1.5), 24.0, 3.0, facecolor="#FFFFFF", edgecolor="#000000", lw=1.0))
    ax.text(19.0, track1_hdr_y, "HOUSEHOLD PROFILING", ha='center', va='center', fontfamily=FONT, fontsize=8.2, fontweight='bold')
    ax.annotate("", xy=(19.0, track1_hdr_y + 1.5), xytext=(19.0, fork_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    ax.add_patch(patches.Rectangle((37.0, track2_hdr_y - 1.5), 24.0, 3.0, facecolor="#FFFFFF", edgecolor="#000000", lw=1.0))
    ax.text(49.0, track2_hdr_y, "HOME VISITS & CARE", ha='center', va='center', fontfamily=FONT, fontsize=8.2, fontweight='bold')
    ax.annotate("", xy=(49.0, track2_hdr_y + 1.5), xytext=(49.0, fork_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # TRACK 1 ACTIONS (LEFT)
    add_box(19.0, 52.5, "4a. Register Household\nand Location", 26.0, 4.8)
    add_box(19.0, 44.0, "4b. Profile Residents\n(Senior, PWD, Pregnant)", 26.0, 4.8)
    add_box(19.0, 35.5, "4c. Assign Household\nHead", 26.0, 4.8)
    ax.annotate("", xy=(19.0, 54.9), xytext=(19.0, track1_hdr_y - 1.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(19.0, 46.4), xytext=(19.0, 50.1), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(19.0, 37.9), xytext=(19.0, 41.6), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # TRACK 2 ACTIONS (RIGHT)
    add_box(49.0, 52.5, "5a. Conduct Home Visit\nand Check Location", 26.0, 4.8)
    add_box(49.0, 44.0, "5b. Record Vital Signs\n(BP, Temperature, Pulse)", 26.0, 4.8)
    add_box(49.0, 35.5, "5c. Record Maternal and\nChild Health Data", 26.0, 4.8)
    ax.annotate("", xy=(49.0, 54.9), xytext=(49.0, track2_hdr_y - 1.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(49.0, 46.4), xytext=(49.0, 50.1), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(49.0, 37.9), xytext=(49.0, 41.6), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # -------------------------------------------------------------------------
    # JOIN NODE
    # -------------------------------------------------------------------------
    join_y = 28.5
    ax.add_patch(patches.Rectangle((7.0, join_y - 0.7), 54.0, 1.4, facecolor="#000000", edgecolor="#000000"))
    ax.plot([19.0, 19.0], [33.1, join_y + 0.7], color="#000000", lw=1.5)
    ax.plot([49.0, 49.0], [33.1, join_y + 0.7], color="#000000", lw=1.5)

    # Rejoined Flow
    add_box(34, 21.5, "6. Save Health and Visit Records", 46.0)
    ax.annotate("", xy=(34, 23.6), xytext=(34, join_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    add_box(34, 13.5, "7. Logout", 46.0)
    ax.annotate("", xy=(34, 15.6), xytext=(34, 19.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # End Node
    end_y = 5.5
    ax.annotate("", xy=(34, end_y + 1.8), xytext=(34, 11.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))
    ax.add_patch(patches.Circle((34, end_y), 1.8, facecolor="#FFFFFF", edgecolor="#000000", lw=1.6))
    ax.add_patch(patches.Circle((34, end_y), 1.1, facecolor="#000000", edgecolor="#000000"))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")


def draw_activity_resident_detailed(output_png):
    """Activity Diagram for Resident with zero text-line collisions."""
    fig, ax = plt.subplots(figsize=(6.8, 10.5), dpi=300)
    ax.set_xlim(0, 68)
    ax.set_ylim(0, 105)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(34, 102.5, "ACTIVITY DIAGRAM: RESIDENT",
            ha='center', va='center', fontfamily=FONT, fontsize=11.0, fontweight='bold', color="#000000")

    # Start Node
    ax.add_patch(patches.Circle((34, 99.0), 1.5, facecolor="#000000", edgecolor="#000000"))

    def add_box(cx, cy, text, w, h=4.2):
        box = patches.FancyBboxPatch((cx - w/2, cy - h/2), w, h,
                                     boxstyle="round,pad=0.2,rounding_size=0.6",
                                     facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
        ax.add_patch(box)
        ax.text(cx, cy, text, ha='center', va='center', fontfamily=FONT, fontsize=9.0, fontweight='bold', color="#000000")

    # 1. Open System
    add_box(34, 93.0, "1. Open Barangay Health Portal", 46.0)
    ax.annotate("", xy=(34, 95.1), xytext=(34, 97.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # 2. Decision: Logged In?
    dia_y = 85.5
    dia = patches.Polygon([[34, dia_y + 2.5], [42, dia_y], [34, dia_y - 2.5], [26, dia_y]],
                          facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
    ax.add_patch(dia)
    ax.text(34, dia_y, "Logged In?", ha='center', va='center', fontfamily=FONT, fontsize=8.5, fontweight='bold')
    ax.annotate("", xy=(34, dia_y + 2.5), xytext=(34, 90.9), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # Not logged in path -> Login / Register
    add_box(53.0, 77.5, "2b. Login or Register\nAccount", 23.0, 4.6)
    ax.plot([42, 53], [dia_y, dia_y], color="#000000", lw=1.4)
    ax.annotate("", xy=(53, 79.8), xytext=(53, dia_y), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.text(44.5, dia_y + 1.2, "[No]", ha='left', va='bottom', fontfamily=FONT, fontsize=8.0, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # Already logged in path
    add_box(21.0, 77.5, "2a. Active User\nSession", 20.0, 4.6)
    ax.plot([26, 21], [dia_y, dia_y], color="#000000", lw=1.4)
    ax.annotate("", xy=(21, 79.8), xytext=(21, dia_y), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.text(25.5, dia_y + 1.2, "[Yes]", ha='right', va='bottom', fontfamily=FONT, fontsize=8.0, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    # Merge into Dashboard
    add_box(34, 70.0, "3. Open Dashboard", 46.0)
    ax.annotate("", xy=(30.0, 72.1), xytext=(21.0, 75.2), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(38.0, 72.1), xytext=(53.0, 75.2), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # -------------------------------------------------------------------------
    # FORK NODE
    # -------------------------------------------------------------------------
    fork_y = 64.5
    ax.add_patch(patches.Rectangle((7.0, fork_y - 0.7), 54.0, 1.4, facecolor="#000000", edgecolor="#000000"))
    ax.annotate("", xy=(34, fork_y + 0.7), xytext=(34, 67.9), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # Track Header Boxes
    track1_hdr_y = 59.5
    track2_hdr_y = 59.5
    ax.add_patch(patches.Rectangle((7.0, track1_hdr_y - 1.5), 24.0, 3.0, facecolor="#FFFFFF", edgecolor="#000000", lw=1.0))
    ax.text(19.0, track1_hdr_y, "ANNOUNCEMENTS & PROFILE", ha='center', va='center', fontfamily=FONT, fontsize=7.8, fontweight='bold')
    ax.annotate("", xy=(19.0, track1_hdr_y + 1.5), xytext=(19.0, fork_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    ax.add_patch(patches.Rectangle((37.0, track2_hdr_y - 1.5), 24.0, 3.0, facecolor="#FFFFFF", edgecolor="#000000", lw=1.0))
    ax.text(49.0, track2_hdr_y, "SERVICES & HEALTH", ha='center', va='center', fontfamily=FONT, fontsize=7.8, fontweight='bold')
    ax.annotate("", xy=(49.0, track2_hdr_y + 1.5), xytext=(49.0, fork_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # TRACK 1 ACTIONS (LEFT)
    add_box(19.0, 52.5, "4a. View Barangay Health\nAnnouncements", 26.0, 4.8)
    add_box(19.0, 44.0, "4b. View Personal and\nHousehold Profile", 26.0, 4.8)
    add_box(19.0, 35.5, "4c. Check Family Member\nInformation", 26.0, 4.8)
    ax.annotate("", xy=(19.0, 54.9), xytext=(19.0, track1_hdr_y - 1.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(19.0, 46.4), xytext=(19.0, 50.1), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(19.0, 37.9), xytext=(19.0, 41.6), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # TRACK 2 ACTIONS (RIGHT)
    add_box(49.0, 52.5, "5a. Fill Out Health Service\nRequest Form", 26.0, 4.8)
    add_box(49.0, 44.0, "5b. Submit Service Request\nto Health Center", 26.0, 4.8)
    add_box(49.0, 35.5, "5c. Track Request Status and\nView Health History", 26.0, 4.8)
    ax.annotate("", xy=(49.0, 54.9), xytext=(49.0, track2_hdr_y - 1.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(49.0, 46.4), xytext=(49.0, 50.1), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))
    ax.annotate("", xy=(49.0, 37.9), xytext=(49.0, 41.6), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.4))

    # -------------------------------------------------------------------------
    # JOIN NODE
    # -------------------------------------------------------------------------
    join_y = 28.5
    ax.add_patch(patches.Rectangle((7.0, join_y - 0.7), 54.0, 1.4, facecolor="#000000", edgecolor="#000000"))
    ax.plot([19.0, 19.0], [33.1, join_y + 0.7], color="#000000", lw=1.5)
    ax.plot([49.0, 49.0], [33.1, join_y + 0.7], color="#000000", lw=1.5)

    # Rejoined Flow
    add_box(34, 21.5, "6. Update Account Activity", 46.0)
    ax.annotate("", xy=(34, 23.6), xytext=(34, join_y - 0.7), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    add_box(34, 13.5, "7. Logout", 46.0)
    ax.annotate("", xy=(34, 15.6), xytext=(34, 19.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))

    # End Node
    end_y = 5.5
    ax.annotate("", xy=(34, end_y + 1.8), xytext=(34, 11.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.5))
    ax.add_patch(patches.Circle((34, end_y), 1.8, facecolor="#FFFFFF", edgecolor="#000000", lw=1.6))
    ax.add_patch(patches.Circle((34, end_y), 1.1, facecolor="#000000", edgecolor="#000000"))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")


# =============================================================================
# 5. CLASS DIAGRAM (FIGURE 5: ZERO OVERLAP - PURE B&W)
# =============================================================================
def draw_class_bw(output_png):
    """Clean UML Class Diagram with zero connector-text overlap."""
    fig, ax = plt.subplots(figsize=(6.8, 5.5), dpi=300)
    ax.set_xlim(0, 68)
    ax.set_ylim(0, 55)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(34, 53.2, "BHWMS SYSTEM CLASS DIAGRAM", ha='center', va='center',
            fontfamily=FONT, fontsize=12.0, fontweight='bold', color="#000000")

    def draw_class(x, y, w, h, name, attrs):
        ax.add_patch(patches.Rectangle((x, y), w, h, facecolor="#FFFFFF", edgecolor="#000000", lw=1.4))
        ax.plot([x, x + w], [y + h - 3.2, y + h - 3.2], color="#000000", lw=1.2)
        ax.text(x + w/2, y + h - 1.6, name, ha='center', va='center',
                fontfamily=FONT, fontsize=9.5, fontweight='bold', color="#000000")
        attr_text = "\n".join(attrs)
        ax.text(x + 0.8, y + h - 4.2, attr_text, ha='left', va='top',
                fontfamily=FONT, fontsize=7.8, linespacing=1.2, color="#000000")

    # Top Row: User, Household, Resident, ServiceRequest
    draw_class(2.0, 28.0, 14.5, 22.0, "User", [
        "+ id : int",
        "+ name : string",
        "+ email : string",
        "+ phone : string",
        "+ password : hash",
        "+ role : enum",
        "+ status : string",
        "+ last_login : date"
    ])

    draw_class(18.5, 28.0, 15.0, 22.0, "Household", [
        "+ id : int",
        "+ household_no : str",
        "+ zone_sitio : string",
        "+ water_source : str",
        "+ toilet_type : str",
        "+ latitude : double",
        "+ longitude : double",
        "+ created_at : date"
    ])

    draw_class(35.5, 28.0, 15.0, 22.0, "Resident", [
        "+ id : int",
        "+ household_id : int",
        "+ first_name : str",
        "+ last_name : str",
        "+ birthdate : date",
        "+ civil_status : str",
        "+ is_head : bool",
        "+ is_pwd : bool",
        "+ is_senior : bool"
    ])

    draw_class(52.5, 28.0, 14.0, 22.0, "ServiceRequest", [
        "+ id : int",
        "+ resident_id : int",
        "+ household_id : int",
        "+ service_type : str",
        "+ req_date : date",
        "+ status : enum",
        "+ notes : text"
    ])

    # Bottom Row: BhwAssignment, VisitSchedule, VisitLog, BarangaySetting
    draw_class(2.0, 2.5, 14.5, 21.0, "BhwAssignment", [
        "+ id : int",
        "+ user_id : int",
        "+ zone_sitio : string",
        "+ assigned_at : date"
    ])

    draw_class(18.5, 2.5, 15.0, 21.0, "VisitSchedule", [
        "+ id : int",
        "+ user_id : int",
        "+ household_id : int",
        "+ scheduled_date : date",
        "+ priority : string",
        "+ status : string"
    ])

    draw_class(35.5, 2.5, 15.0, 21.0, "VisitLog", [
        "+ id : int",
        "+ schedule_id : int",
        "+ resident_id : int",
        "+ blood_pressure : str",
        "+ temperature : float",
        "+ pulse_rate : int",
        "+ latitude : double",
        "+ longitude : double"
    ])

    draw_class(52.5, 2.5, 14.0, 21.0, "BarangaySetting", [
        "+ id : int",
        "+ barangay_name : str",
        "+ municipality : str",
        "+ center_lat : double",
        "+ center_lng : double",
        "+ announcement : text"
    ])

    # Multiplicity connectors with safe white background padding
    ax.plot([16.5, 18.5], [38.0, 38.0], color="#000000", lw=1.2)
    ax.text(17.5, 39.2, "1..*", ha='center', va='bottom', fontfamily=FONT, fontsize=7.5, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    ax.plot([33.5, 35.5], [38.0, 38.0], color="#000000", lw=1.2)
    ax.text(34.5, 39.2, "1..*", ha='center', va='bottom', fontfamily=FONT, fontsize=7.5, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    ax.plot([50.5, 52.5], [38.0, 38.0], color="#000000", lw=1.2)
    ax.text(51.5, 39.2, "0..*", ha='center', va='bottom', fontfamily=FONT, fontsize=7.5, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    ax.plot([26.0, 26.0], [28.0, 23.5], color="#000000", lw=1.2)
    ax.text(27.2, 25.5, "1..*", ha='left', va='center', fontfamily=FONT, fontsize=7.5, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    ax.plot([43.0, 43.0], [28.0, 23.5], color="#000000", lw=1.2)
    ax.text(44.2, 25.5, "0..*", ha='left', va='center', fontfamily=FONT, fontsize=7.5, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")


# =============================================================================
# 6. SEQUENCE DIAGRAMS (ZERO OVERLAP - WHITE BOUNDING BOX ON ALL MESSAGES)
# =============================================================================
def draw_sequence_short_bond(output_png, title, lifelines, messages):
    """
    Sequence diagram scaled for short bond paper.
    Width: 6.8 in, Height: 8.2 in.
    White background on message labels ensures ZERO collision with vertical lifelines!
    """
    fig, ax = plt.subplots(figsize=(6.8, 8.2), dpi=300)
    ax.set_xlim(0, 68)
    ax.set_ylim(0, 82)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Title
    ax.text(34, 79.5, title, ha='center', va='center',
            fontfamily=FONT, fontsize=11.0, fontweight='bold', color="#000000")

    # Draw Lifelines Header Boxes
    for name, x in lifelines:
        box_w = 12.0
        box = patches.Rectangle((x - box_w/2, 72.0), box_w, 4.5,
                                facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
        ax.add_patch(box)
        ax.text(x, 74.2, name, ha='center', va='center',
                fontfamily=FONT, fontsize=8.6, fontweight='bold', color="#000000")
        # Lifeline dashed vertical line
        ax.plot([x, x], [72.0, 3.5], linestyle="--", color="#000000", lw=1.0)

    # Messages
    for y, x1, x2, label, style in messages:
        if style == "self":
            # Self call
            ax.annotate("", xy=(x1, y - 2.0), xytext=(x1, y),
                        arrowprops=dict(arrowstyle="->", color="#000000", lw=1.3,
                                        connectionstyle="arc,angleA=0,armA=10,angleB=90,armB=8,rad=2"))
            ax.text(x1 + 4.5, y - 1.0, label, ha='left', va='center',
                    fontfamily=FONT, fontsize=8.0, fontweight='bold', color="#000000",
                    bbox=dict(boxstyle='square,pad=0.15', facecolor='#FFFFFF', edgecolor='none'))
        else:
            is_return = (style == "--")
            ax.annotate("", xy=(x2, y), xytext=(x1, y),
                        arrowprops=dict(arrowstyle="->" if not is_return else "-|>",
                                        linestyle="solid" if not is_return else "dashed",
                                        color="#000000", lw=1.3))
            mid_x = (x1 + x2) / 2
            # White bbox guarantees the text floats clearly over any vertical dashed lifeline lines!
            ax.text(mid_x, y + 0.8, label, ha='center', va='bottom',
                    fontfamily=FONT, fontsize=8.0, fontweight='bold', color="#000000",
                    bbox=dict(boxstyle='square,pad=0.2', facecolor='#FFFFFF', edgecolor='none'))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")


# =============================================================================
# 7. SYSTEM ARCHITECTURE (FIGURE 7: ZERO OVERLAP)
# =============================================================================
def draw_system_architecture_bw(output_png):
    """System Architecture with zero text-line collisions."""
    fig, ax = plt.subplots(figsize=(6.8, 4.8), dpi=300)
    ax.set_xlim(0, 68)
    ax.set_ylim(0, 48)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(34, 45.5, "SYSTEM ARCHITECTURE DIAGRAM",
            ha='center', va='center', fontfamily=FONT, fontsize=11.5, fontweight='bold', color="#000000")

    # Three Tiers: Client Tier, Application Tier, Data Tier
    # 1. Client Tier
    ax.add_patch(patches.Rectangle((2.0, 3.5), 18.5, 38.5, fill=False, edgecolor="#000000", lw=1.4, linestyle="--"))
    ax.text(11.2, 39.8, "Client Tier", ha='center', va='center', fontfamily=FONT, fontsize=10.0, fontweight='bold')

    # 2. Application Tier
    ax.add_patch(patches.Rectangle((25.0, 3.5), 18.0, 38.5, fill=False, edgecolor="#000000", lw=1.4, linestyle="--"))
    ax.text(34.0, 39.8, "Application Tier", ha='center', va='center', fontfamily=FONT, fontsize=10.0, fontweight='bold')

    # 3. Data Tier
    ax.add_patch(patches.Rectangle((47.5, 3.5), 18.5, 38.5, fill=False, edgecolor="#000000", lw=1.4, linestyle="--"))
    ax.text(56.7, 39.8, "Data Tier", ha='center', va='center', fontfamily=FONT, fontsize=10.0, fontweight='bold')

    # Devices in Client Tier
    # Desktop
    def draw_pc(x, y):
        ax.add_patch(patches.Rectangle((x-3.2, y+0.8), 6.4, 4.2, fill=False, edgecolor="#000000", lw=1.3))
        ax.add_patch(patches.Rectangle((x-2.7, y+1.3), 5.4, 3.2, fill=False, edgecolor="#000000", lw=0.8))
        ax.plot([x, x], [y+0.8, y-0.2], color="#000000", lw=1.3)
        ax.plot([x-1.8, x+1.8], [y-0.2, y-0.2], color="#000000", lw=1.3)
        ax.text(x, y - 2.4, "Desktop Computer", ha='center', va='top', fontfamily=FONT, fontsize=8.5, fontweight='bold')

    # Laptop
    def draw_laptop(x, y):
        ax.add_patch(patches.Rectangle((x-3.0, y+0.6), 6.0, 3.8, fill=False, edgecolor="#000000", lw=1.3))
        ax.add_patch(patches.Polygon([(x-3.6, y+0.6), (x+3.6, y+0.6), (x+3.2, y-0.3), (x-3.2, y-0.3)],
                                     fill=False, edgecolor="#000000", lw=1.1))
        ax.text(x, y - 2.0, "Laptop", ha='center', va='top', fontfamily=FONT, fontsize=8.5, fontweight='bold')

    # Mobile Phone
    def draw_phone(x, y):
        ax.add_patch(patches.FancyBboxPatch((x-1.5, y-0.2), 3.0, 5.8, boxstyle="round,pad=0.1,rounding_size=0.3",
                                            fill=False, edgecolor="#000000", lw=1.3))
        ax.add_patch(patches.Rectangle((x-1.2, y+0.6), 2.4, 4.2, fill=False, edgecolor="#000000", lw=0.8))
        ax.add_patch(patches.Circle((x, y+0.2), 0.25, fill=False, edgecolor="#000000", lw=0.8))
        ax.text(x, y - 2.0, "Mobile Phone", ha='center', va='top', fontfamily=FONT, fontsize=8.5, fontweight='bold')

    draw_pc(11.2, 31.0)
    draw_laptop(11.2, 19.5)
    draw_phone(11.2, 8.5)

    # Server in Application Tier
    def draw_server_rack(x, y):
        for offset in [3.8, 0.0, -3.8]:
            ax.add_patch(patches.Rectangle((x-5.5, y+offset-1.4), 11.0, 2.8, fill=False, edgecolor="#000000", lw=1.3))
            ax.add_patch(patches.Circle((x-4.0, y+offset), 0.4, fill=False, edgecolor="#000000", lw=0.9))
            ax.add_patch(patches.Circle((x-2.8, y+offset), 0.4, fill=False, edgecolor="#000000", lw=0.9))
            ax.plot([x-1.0, x+4.2], [y+offset, y+offset], color="#000000", lw=0.9)
        ax.text(x, y - 7.5, "Web Server", ha='center', va='top', fontfamily=FONT, fontsize=9.5, fontweight='bold')

    draw_server_rack(34.0, 22.0)

    # Database in Data Tier
    def draw_database(x, y):
        for offset in [4.0, 1.2, -1.6, -4.4]:
            ellipse = patches.Ellipse((x, y+offset), 8.0, 2.4, fill=False, edgecolor="#000000", lw=1.3)
            ax.add_patch(ellipse)
        ax.plot([x-4.0, x-4.0], [y-4.4, y+4.0], color="#000000", lw=1.3)
        ax.plot([x+4.0, x+4.0], [y-4.4, y+4.0], color="#000000", lw=1.3)
        ax.text(x, y - 7.5, "Database Server", ha='center', va='top', fontfamily=FONT, fontsize=9.5, fontweight='bold')

    draw_database(56.7, 22.0)

    # Inter-tier communication arrows with white background text padding
    ax.annotate("", xy=(28.0, 25.0), xytext=(20.5, 31.0), arrowprops=dict(arrowstyle="<->", color="#000000", lw=1.4))
    ax.annotate("", xy=(28.0, 22.0), xytext=(20.5, 19.5), arrowprops=dict(arrowstyle="<->", color="#000000", lw=1.4))
    ax.annotate("", xy=(28.0, 19.0), xytext=(20.5, 8.5), arrowprops=dict(arrowstyle="<->", color="#000000", lw=1.4))
    ax.text(23.2, 23.5, "HTTP / HTTPS", ha='center', va='center', fontfamily=FONT, fontsize=8.0, fontweight='bold', rotation=90,
            bbox=dict(boxstyle='square,pad=0.2', facecolor='#FFFFFF', edgecolor='none'))

    ax.annotate("", xy=(52.5, 22.0), xytext=(39.5, 22.0), arrowprops=dict(arrowstyle="<->", color="#000000", lw=1.4))
    ax.text(46.0, 23.8, "Database Connection", ha='center', va='bottom', fontfamily=FONT, fontsize=8.0, fontweight='bold',
            bbox=dict(boxstyle='square,pad=0.2', facecolor='#FFFFFF', edgecolor='none'))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")


# =============================================================================
# MAIN ORCHESTRATOR
# =============================================================================
if __name__ == '__main__':
    print("Generating pure black & white UML diagrams with ZERO text-line overlaps...")

    # 1. Framework & SDLC
    draw_ipo_bw('Documentation/figures/figure1_ipo.png')
    draw_sdlc_bw('Documentation/figures/figure2_sdlc.png')

    # 2. Use Case Diagrams (Simplified general terms, zero overlap)
    draw_usecase_short_bond(
        'Documentation/figures/figure3a_usecase_admin.png',
        "Punong Barangay\n(Administrator)",
        "Administrator Module",
        [
            "Manage User Accounts",
            "Manage Barangay Settings",
            "View Reports & Analytics",
            "View Activity Logs",
            "Backup & Restore Data",
            "Evaluate System Quality"
        ]
    )

    draw_usecase_short_bond(
        'Documentation/figures/figure3b_usecase_secretary.png',
        "Barangay\nSecretary",
        "Secretary Module",
        [
            "Assign Health Workers",
            "Review Service Requests",
            "Schedule Home Visits",
            "Manage Household Records",
            "Post Health Announcements",
            "Generate Reports"
        ]
    )

    draw_usecase_short_bond(
        'Documentation/figures/figure3c_usecase_bhw.png',
        "Barangay Health\nWorker (BHW)",
        "Health Worker Module",
        [
            "Register Households",
            "Profile Residents",
            "View Visit Schedule",
            "Record Location",
            "Verify Location",
            "Record Health Data"
        ]
    )

    draw_usecase_short_bond(
        'Documentation/figures/figure3d_usecase_resident.png',
        "Barangay\nResident",
        "Resident Portal",
        [
            "Login",
            "View Dashboard",
            "Request Health Service",
            "Track Request Status",
            "View Health Records",
            "View Announcements"
        ]
    )

    # 3. Activity Diagrams (Zero text-line overlap, clear track header boxes, Fork & Join)
    draw_activity_admin_detailed('Documentation/figures/figure4a_activity_admin.png')
    draw_activity_secretary_detailed('Documentation/figures/figure4b_activity_secretary.png')
    draw_activity_bhw_detailed('Documentation/figures/figure4c_activity_bhw.png')
    draw_activity_resident_detailed('Documentation/figures/figure4d_activity_resident.png')

    # 4. Class Diagram (Zero overlap)
    draw_class_bw('Documentation/figures/figure5_class.png')

    # 5. Sequence Diagrams (Zero overlap with vertical lifelines)
    draw_sequence_short_bond(
        'Documentation/figures/figure6a_sequence_admin.png',
        "SEQUENCE DIAGRAM: ADMINISTRATOR",
        [("Administrator", 7), ("User Interface", 22), ("Controller", 42), ("Database", 61)],
        [
            (68.0, 7, 22, "1: login(username, password)", "->"),
            (64.0, 22, 42, "2: verifyCredentials()", "->"),
            (60.0, 42, 61, "3: queryUser()", "->"),
            (56.0, 61, 42, "4: returnUserData()", "--"),
            (52.0, 42, 22, "5: showDashboard()", "--"),
            (48.0, 7, 22, "6: openUserManagement()", "->"),
            (44.0, 22, 42, "7: addUser(userInfo)", "->"),
            (40.0, 42, 61, "8: saveUser()", "->"),
            (36.0, 61, 42, "9: confirmUserSaved()", "--"),
            (32.0, 7, 22, "10: updateSettings(info)", "->"),
            (28.0, 22, 42, "11: saveSettings()", "->"),
            (24.0, 42, 61, "12: updateSettingsData()", "->"),
            (20.0, 7, 22, "13: requestBackup()", "->"),
            (16.0, 22, 42, "14: executeBackup()", "->"),
            (12.0, 42, 61, "15: exportData()", "->"),
            (8.0, 42, 22, "16: showSuccessMessage()", "--")
        ]
    )

    draw_sequence_short_bond(
        'Documentation/figures/figure6b_sequence_secretary.png',
        "SEQUENCE DIAGRAM: BARANGAY SECRETARY",
        [("Secretary", 7), ("User Interface", 22), ("Controller", 42), ("Database", 61)],
        [
            (68.0, 7, 22, "1: login(username, password)", "->"),
            (64.0, 22, 42, "2: verifyCredentials()", "->"),
            (60.0, 42, 61, "3: queryUser()", "->"),
            (56.0, 61, 42, "4: returnUserData()", "--"),
            (52.0, 42, 22, "5: showDashboard()", "--"),
            (48.0, 7, 22, "6: assignWorkerToArea()", "->"),
            (44.0, 22, 42, "7: saveAssignment()", "->"),
            (40.0, 42, 61, "8: insertAssignment()", "->"),
            (36.0, 7, 22, "9: viewPendingRequests()", "->"),
            (32.0, 22, 42, "10: getRequests()", "->"),
            (28.0, 42, 61, "11: queryRequests()", "->"),
            (24.0, 61, 22, "12: returnRequestList()", "--"),
            (20.0, 7, 22, "13: scheduleVisit(data)", "->"),
            (16.0, 22, 42, "14: updateRequestStatus()", "->"),
            (12.0, 42, 61, "15: saveSchedule()", "->"),
            (8.0, 42, 22, "16: confirmScheduled()", "--")
        ]
    )

    draw_sequence_short_bond(
        'Documentation/figures/figure6c_sequence_bhw.png',
        "SEQUENCE DIAGRAM: BARANGAY HEALTH WORKER (BHW)",
        [("Health Worker", 7), ("User Interface", 22), ("Controller", 42), ("Database", 61)],
        [
            (68.0, 7, 22, "1: login(username, password)", "->"),
            (64.0, 22, 42, "2: verifyCredentials()", "->"),
            (60.0, 42, 61, "3: queryUser()", "->"),
            (56.0, 61, 42, "4: returnUserData()", "--"),
            (52.0, 42, 22, "5: showSchedule()", "--"),
            (48.0, 7, 22, "6: registerHousehold(info)", "->"),
            (44.0, 22, 42, "7: saveHouseholdData()", "->"),
            (40.0, 42, 61, "8: insertHousehold()", "->"),
            (36.0, 7, 22, "9: profileResidents(members)", "->"),
            (32.0, 22, 42, "10: saveResidentsData()", "->"),
            (28.0, 42, 61, "11: insertResidents()", "->"),
            (24.0, 7, 22, "12: recordVisit(vitals, location)", "->"),
            (20.0, 22, 42, "13: verifyLocation()", "->"),
            (16.0, 42, 42, "14: checkDistance()", "self"),
            (12.0, 42, 61, "15: saveVisitRecord()", "->"),
            (8.0, 42, 22, "16: showSavedNotice()", "--")
        ]
    )

    draw_sequence_short_bond(
        'Documentation/figures/figure6d_sequence_resident.png',
        "SEQUENCE DIAGRAM: RESIDENT",
        [("Resident", 7), ("User Interface", 22), ("Controller", 42), ("Database", 61)],
        [
            (68.0, 7, 22, "1: login(username, password)", "->"),
            (64.0, 22, 42, "2: verifyCredentials()", "->"),
            (60.0, 42, 61, "3: queryUser()", "->"),
            (56.0, 61, 42, "4: returnUserData()", "--"),
            (52.0, 42, 22, "5: showDashboard()", "--"),
            (48.0, 7, 22, "6: viewAnnouncements()", "->"),
            (44.0, 22, 42, "7: getAnnouncements()", "->"),
            (40.0, 42, 61, "8: queryAnnouncements()", "->"),
            (36.0, 61, 22, "9: returnAnnouncements()", "--"),
            (32.0, 7, 22, "10: submitRequest(service, date)", "->"),
            (28.0, 22, 42, "11: saveRequestData()", "->"),
            (24.0, 42, 61, "12: insertRequest()", "->"),
            (20.0, 61, 22, "13: returnTicketNumber()", "--"),
            (16.0, 7, 22, "14: checkRequestStatus()", "->"),
            (12.0, 22, 42, "15: getStatusAndVitals()", "->"),
            (8.0, 42, 22, "16: displayStatusAndHistory()", "--")
        ]
    )

    # 6. System Architecture (Zero overlap)
    draw_system_architecture_bw('Documentation/figures/figure7_architecture.png')

    print("All diagrams regenerated with ZERO text-line overlaps successfully!")
