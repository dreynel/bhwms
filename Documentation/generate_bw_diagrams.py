# -*- coding: utf-8 -*-
"""
Generate Pure Black & White Academic UML Diagrams for BHWMS
- Strict Pure Black and White (No colors, no gradients, looks human-made in StarUML / Visio)
- 1 Actor per Diagram for Use Case, Activity, and Sequence
- System Architecture with clean graphic hardware/server icons and simplified object names
- High-Resolution 300 DPI PNG and SVG formats
- Typography: Times New Roman, bold headers, standardized UML shapes
"""
import os
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.patches as patches
from matplotlib.path import Path

os.makedirs('Documentation/figures', exist_ok=True)
FONT = 'Times New Roman'

def draw_stick_actor(ax, x, y, label):
    """Draw a classic standard UML stick figure in pure black and white."""
    # Head
    head = patches.Circle((x, y + 4.2), 1.6, facecolor="#FFFFFF", edgecolor="#000000", lw=1.5)
    ax.add_patch(head)
    # Body
    ax.plot([x, x], [y + 2.6, y - 0.6], color="#000000", lw=1.8)
    # Arms
    ax.plot([x - 2.8, x + 2.8], [y + 1.6, y + 1.6], color="#000000", lw=1.8)
    # Left leg
    ax.plot([x, x - 2.2], [y - 0.6, y - 4.0], color="#000000", lw=1.8)
    # Right leg
    ax.plot([x, x + 2.2], [y - 0.6, y - 4.0], color="#000000", lw=1.8)
    # Label
    ax.text(x, y - 6.0, label, ha='center', va='top', fontfamily=FONT, fontsize=9.5, fontweight='bold', color="#000000")

# =============================================================================
# 1. USE CASE DIAGRAMS (1 ACTOR PER DIAGRAM) - PURE B&W
# =============================================================================
def draw_usecase_1actor(output_png, actor_name, boundary_title, use_cases, output_svg=None):
    fig, ax = plt.subplots(figsize=(8.5, 5.8), dpi=300)
    ax.set_xlim(0, 85)
    ax.set_ylim(0, 58)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # System Boundary Box
    rect_box = patches.Rectangle(
        (22, 3), 60, 52, facecolor="#FFFFFF", edgecolor="#000000", linewidth=1.5
    )
    ax.add_patch(rect_box)
    ax.text(52, 52.5, boundary_title, ha='center', va='center', fontfamily=FONT, fontsize=10.5, fontweight='bold', color="#000000")

    # Draw Single Actor on Left
    draw_stick_actor(ax, 11, 28, actor_name)

    # Calculate use case vertical positions
    n = len(use_cases)
    start_y = 45.0
    spacing = 40.0 / max(n - 1, 1)

    for i, title in enumerate(use_cases):
        cy = start_y - (i * spacing)
        cx = 52.0
        # Oval
        ellipse = patches.Ellipse(
            (cx, cy), 32, 5.8, facecolor="#FFFFFF", edgecolor="#000000", linewidth=1.3
        )
        ax.add_patch(ellipse)
        ax.text(cx, cy, title, ha='center', va='center', fontfamily=FONT, fontsize=9.0, color="#000000")

        # Straight Solid Line Connection
        ax.plot([14.0, cx - 16.0], [29.5, cy], color="#000000", lw=1.1)

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 2. ACTIVITY DIAGRAMS (1 ROLE PER DIAGRAM) - PURE B&W
# =============================================================================
def draw_activity_single_role(output_png, title, steps, decision=None, output_svg=None):
    fig, ax = plt.subplots(figsize=(6.5, 9.0), dpi=300)
    ax.set_xlim(0, 65)
    ax.set_ylim(0, 90)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(32.5, 87.5, title, ha='center', va='center', fontfamily=FONT, fontsize=10.5, fontweight='bold', color="#000000")

    # Start Node (Solid Black Circle)
    start_c = patches.Circle((32.5, 83.5), 1.4, facecolor="#000000", edgecolor="#000000")
    ax.add_patch(start_c)

    if not decision:
        # Straight linear activity flow
        n = len(steps)
        curr_y = 76.5
        spacing = 64.0 / n

        prev_y = 82.1
        for i, text in enumerate(steps):
            box_y = curr_y - (i * spacing)
            rect = patches.FancyBboxPatch(
                (9.0, box_y - 2.8), 47, 5.6, boxstyle="round,pad=0.2,rounding_size=0.8",
                facecolor="#FFFFFF", edgecolor="#000000", linewidth=1.2
            )
            ax.add_patch(rect)
            ax.text(32.5, box_y, text, ha='center', va='center', fontfamily=FONT, fontsize=8.6, color="#000000")

            # Arrow from previous
            ax.annotate("", xy=(32.5, box_y + 2.8), xytext=(32.5, prev_y),
                        arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
            prev_y = box_y - 2.8

        # Stop Node (Bullseye Circle)
        stop_y = prev_y - 4.5
        ax.annotate("", xy=(32.5, stop_y + 1.5), xytext=(32.5, prev_y),
                    arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
        stop_outer = patches.Circle((32.5, stop_y), 1.6, facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
        stop_inner = patches.Circle((32.5, stop_y), 1.0, facecolor="#000000", edgecolor="#000000")
        ax.add_patch(stop_outer)
        ax.add_patch(stop_inner)

    else:
        # Activity with Decision Diamond (BHW Proximity Validation)
        pre_steps, dia_text, yes_text, no_text, post_text = decision
        curr_y = 76.5
        prev_y = 82.1
        for i, text in enumerate(pre_steps):
            box_y = curr_y - (i * 8.2)
            rect = patches.FancyBboxPatch(
                (8.0, box_y - 2.6), 49, 5.2, boxstyle="round,pad=0.2,rounding_size=0.8",
                facecolor="#FFFFFF", edgecolor="#000000", linewidth=1.2
            )
            ax.add_patch(rect)
            ax.text(32.5, box_y, text, ha='center', va='center', fontfamily=FONT, fontsize=8.4, color="#000000")
            ax.annotate("", xy=(32.5, box_y + 2.6), xytext=(32.5, prev_y),
                        arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
            prev_y = box_y - 2.6

        # Decision Diamond
        dia_y = prev_y - 5.5
        diamond = patches.Polygon([
            (32.5, dia_y + 3.4), (41.5, dia_y), (32.5, dia_y - 3.4), (23.5, dia_y)
        ], facecolor="#FFFFFF", edgecolor="#000000", lw=1.3)
        ax.add_patch(diamond)
        ax.text(32.5, dia_y, dia_text, ha='center', va='center', fontfamily=FONT, fontsize=7.6, fontweight='bold', color="#000000")
        ax.annotate("", xy=(32.5, dia_y + 3.4), xytext=(32.5, prev_y),
                    arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

        # Branch Left (Yes) & Branch Right (No)
        branch_y = dia_y - 8.0
        # Yes Box
        rect_yes = patches.FancyBboxPatch(
            (5.0, branch_y - 2.6), 25, 5.2, boxstyle="round,pad=0.2,rounding_size=0.8",
            facecolor="#FFFFFF", edgecolor="#000000", linewidth=1.2
        )
        ax.add_patch(rect_yes)
        ax.text(17.5, branch_y, yes_text, ha='center', va='center', fontfamily=FONT, fontsize=7.8, color="#000000")

        # No Box
        rect_no = patches.FancyBboxPatch(
            (35.0, branch_y - 2.6), 25, 5.2, boxstyle="round,pad=0.2,rounding_size=0.8",
            facecolor="#FFFFFF", edgecolor="#000000", linewidth=1.2
        )
        ax.add_patch(rect_no)
        ax.text(47.5, branch_y, no_text, ha='center', va='center', fontfamily=FONT, fontsize=7.8, color="#000000")

        # Arrows from diamond to branches
        ax.annotate("", xy=(17.5, branch_y + 2.6), xytext=(23.5, dia_y),
                    arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
        ax.text(18.0, dia_y + 0.8, "[Yes]", fontfamily=FONT, fontsize=8.0, fontweight='bold')

        ax.annotate("", xy=(47.5, branch_y + 2.6), xytext=(41.5, dia_y),
                    arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
        ax.text(43.5, dia_y + 0.8, "[No]", fontfamily=FONT, fontsize=8.0, fontweight='bold')

        # Merge to Post step
        post_y = branch_y - 9.0
        rect_post = patches.FancyBboxPatch(
            (9.0, post_y - 2.6), 47, 5.2, boxstyle="round,pad=0.2,rounding_size=0.8",
            facecolor="#FFFFFF", edgecolor="#000000", linewidth=1.2
        )
        ax.add_patch(rect_post)
        ax.text(32.5, post_y, post_text, ha='center', va='center', fontfamily=FONT, fontsize=8.2, color="#000000")

        ax.annotate("", xy=(25.0, post_y + 2.6), xytext=(17.5, branch_y - 2.6),
                    arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
        ax.annotate("", xy=(40.0, post_y + 2.6), xytext=(47.5, branch_y - 2.6),
                    arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

        # Stop node
        stop_y = post_y - 5.5
        ax.annotate("", xy=(32.5, stop_y + 1.5), xytext=(32.5, post_y - 2.6),
                    arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
        stop_outer = patches.Circle((32.5, stop_y), 1.6, facecolor="#FFFFFF", edgecolor="#000000", lw=1.4)
        stop_inner = patches.Circle((32.5, stop_y), 1.0, facecolor="#000000", edgecolor="#000000")
        ax.add_patch(stop_outer)
        ax.add_patch(stop_inner)

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 3. SEQUENCE DIAGRAMS (1 ACTOR PER DIAGRAM) - PURE B&W
# =============================================================================
def draw_sequence_single_role(output_png, title, lifelines, messages, output_svg=None):
    fig, ax = plt.subplots(figsize=(8.5, 6.2), dpi=300)
    ax.set_xlim(0, 85)
    ax.set_ylim(0, 62)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Title
    ax.text(42.5, 59.5, title, ha='center', va='center', fontfamily=FONT, fontsize=10.0, fontweight='bold', color="#000000")

    # Draw Lifelines Header Boxes
    for name, x in lifelines:
        box = patches.Rectangle(
            (x - 8.5, 52), 17, 5.0, facecolor="#FFFFFF", edgecolor="#000000", lw=1.3
        )
        ax.add_patch(box)
        ax.text(x, 54.5, name, ha='center', va='center', fontfamily=FONT, fontsize=8.0, fontweight='bold', color="#000000")
        # Lifeline vertical dashed line
        ax.plot([x, x], [52, 5], linestyle="--", color="#000000", lw=1.0)

    # Messages
    for y, x1, x2, label, style in messages:
        if style == "self":
            ax.annotate("", xy=(x1, y - 2.5), xytext=(x1, y),
                        arrowprops=dict(arrowstyle="->", color="#000000", lw=1.1,
                                        connectionstyle="arc,angleA=0,armA=12,angleB=90,armB=10,rad=3"))
            ax.text(x1 + 6.0, y - 1.2, label, ha='left', va='center', fontfamily=FONT, fontsize=7.5, color="#000000")
        else:
            ax.annotate("", xy=(x2, y), xytext=(x1, y),
                        arrowprops=dict(arrowstyle="->" if style=="->" else "-|>",
                                        linestyle="solid" if style=="->" else "dashed",
                                        color="#000000", lw=1.1))
            mid_x = (x1 + x2) / 2
            ax.text(mid_x, y + 1.2, label, ha='center', va='bottom', fontfamily=FONT, fontsize=7.5, color="#000000")

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 4. CLASS DIAGRAM - PURE B&W
# =============================================================================
def draw_class_diagram_bw(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(10.0, 7.5), dpi=300)
    ax.set_xlim(0, 100)
    ax.set_ylim(0, 75)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(50, 72.5, "CLASS DIAGRAM: BARANGAY HEALTH WORKER MANAGEMENT SYSTEM",
            ha='center', va='center', fontfamily=FONT, fontsize=10.5, fontweight='bold', color="#000000")

    def draw_class_box(x, y, w, h, class_name, attributes):
        rect = patches.Rectangle((x, y), w, h, facecolor="#FFFFFF", edgecolor="#000000", lw=1.3)
        ax.add_patch(rect)
        hdr_h = 3.2
        hdr_line_y = y + h - hdr_h
        ax.plot([x, x + w], [hdr_line_y, hdr_line_y], color="#000000", lw=1.1)
        ax.text(x + w/2, y + h - hdr_h/2, class_name, ha='center', va='center',
                fontfamily=FONT, fontsize=8.5, fontweight='bold', color="#000000")
        attr_text = "\n".join(attributes)
        ax.text(x + 0.8, hdr_line_y - 0.8, attr_text, ha='left', va='top',
                fontfamily=FONT, fontsize=7.2, linespacing=1.1, color="#000000")

    # Classes
    draw_class_box(2, 46, 21, 22, "User", [
        "+ id : int",
        "+ name : string",
        "+ email : string",
        "+ phone_number : string",
        "+ password : string",
        "+ role : string",
        "+ is_active : boolean"
    ])

    draw_class_box(26, 46, 22, 22, "Household", [
        "+ id : int",
        "+ household_no : string",
        "+ zone_sitio : string",
        "+ water_source : string",
        "+ toilet_type : string",
        "+ latitude : double",
        "+ longitude : double"
    ])

    draw_class_box(51, 44, 23, 24, "Resident", [
        "+ id : int",
        "+ household_id : int",
        "+ first_name : string",
        "+ last_name : string",
        "+ birthdate : date",
        "+ gender : string",
        "+ civil_status : string",
        "+ is_head : boolean",
        "+ is_pwd : boolean",
        "+ is_senior : boolean",
        "+ is_pregnant : boolean"
    ])

    draw_class_box(77, 46, 21, 22, "ServiceRequest", [
        "+ id : int",
        "+ resident_id : int",
        "+ household_id : int",
        "+ service_type : string",
        "+ preferred_date : date",
        "+ notes : string",
        "+ status : string"
    ])

    draw_class_box(2, 14, 21, 24, "BhwAssignment", [
        "+ id : int",
        "+ user_id : int",
        "+ zone_sitio : string",
        "+ assigned_at : datetime"
    ])

    draw_class_box(26, 14, 22, 24, "VisitSchedule", [
        "+ id : int",
        "+ user_id : int",
        "+ household_id : int",
        "+ resident_id : int",
        "+ scheduled_date : date",
        "+ priority : string",
        "+ status : string"
    ])

    draw_class_box(51, 14, 23, 24, "VisitLog", [
        "+ id : int",
        "+ schedule_id : int",
        "+ user_id : int",
        "+ resident_id : int",
        "+ visit_date : datetime",
        "+ blood_pressure : string",
        "+ temperature : float",
        "+ pulse_rate : int",
        "+ remarks : string",
        "+ latitude : double",
        "+ longitude : double"
    ])

    draw_class_box(77, 14, 21, 24, "BarangaySetting", [
        "+ id : int",
        "+ barangay_name : string",
        "+ municipality : string",
        "+ province : string",
        "+ center_latitude : double",
        "+ center_longitude : double",
        "+ announcement_text : string"
    ])

    # Connectors
    ax.plot([12.5, 12.5], [46, 38], color="#000000", lw=1.2)
    ax.text(13.2, 42, "1..*", fontfamily=FONT, fontsize=7.2)

    ax.plot([48, 51], [57, 57], color="#000000", lw=1.2)
    ax.text(48.5, 58, "1..*", fontfamily=FONT, fontsize=7.2)

    ax.plot([74, 77], [57, 57], color="#000000", lw=1.2)
    ax.text(74.5, 58, "0..*", fontfamily=FONT, fontsize=7.2)

    ax.plot([37, 37], [46, 38], color="#000000", lw=1.2)
    ax.text(37.5, 42, "0..*", fontfamily=FONT, fontsize=7.2)

    ax.plot([48, 51], [26, 26], color="#000000", lw=1.2)
    ax.text(48.5, 27, "0..1", fontfamily=FONT_FAMILY if 'FONT_FAMILY' in globals() else FONT, fontsize=7.2)

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 5. SYSTEM ARCHITECTURE WITH REALISTIC GRAPHIC IMAGES / ICONS - PURE B&W
# =============================================================================
def draw_system_architecture_bw(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(9.5, 6.2), dpi=300)
    ax.set_xlim(0, 95)
    ax.set_ylim(0, 62)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(47.5, 59.5, "SYSTEM ARCHITECTURE DIAGRAM",
            ha='center', va='center', fontfamily=FONT, fontsize=11, fontweight='bold', color="#000000")

    # Three Tier Boundary Panels (Clean dashed boxes)
    # 1. Client Tier
    ax.add_patch(patches.Rectangle((3, 5), 26, 51, fill=False, edgecolor="#000000", lw=1.3, linestyle="--"))
    ax.text(16, 53.5, "Client Tier", ha='center', va='center', fontfamily=FONT, fontsize=10.0, fontweight='bold')

    # 2. Application Tier
    ax.add_patch(patches.Rectangle((35, 5), 26, 51, fill=False, edgecolor="#000000", lw=1.3, linestyle="--"))
    ax.text(48, 53.5, "Application Tier", ha='center', va='center', fontfamily=FONT, fontsize=10.0, fontweight='bold')

    # 3. Data Tier
    ax.add_patch(patches.Rectangle((67, 5), 25, 51, fill=False, edgecolor="#000000", lw=1.3, linestyle="--"))
    ax.text(79.5, 53.5, "Data Tier", ha='center', va='center', fontfamily=FONT, fontsize=10.0, fontweight='bold')

    # Vector Drawing Functions for Hardware Objects (Pure B&W Line Art)
    def draw_pc(x, y):
        # Monitor
        ax.add_patch(patches.Rectangle((x-4.0, y+1.0), 8.0, 5.5, fill=False, edgecolor="#000000", lw=1.3))
        ax.add_patch(patches.Rectangle((x-3.5, y+1.6), 7.0, 4.3, fill=False, edgecolor="#000000", lw=0.8))
        # Stand
        ax.plot([x, x], [y+1.0, y-0.4], color="#000000", lw=1.5)
        ax.plot([x-2.2, x+2.2], [y-0.4, y-0.4], color="#000000", lw=1.5)
        # Keyboard
        ax.add_patch(patches.Rectangle((x-3.5, y-1.6), 7.0, 0.8, fill=False, edgecolor="#000000", lw=0.8))
        ax.text(x, y - 3.2, "Desktop Computer", ha='center', va='top', fontfamily=FONT, fontsize=8.5, fontweight='bold')

    def draw_laptop(x, y):
        # Screen
        ax.add_patch(patches.Rectangle((x-3.6, y+0.8), 7.2, 4.8, fill=False, edgecolor="#000000", lw=1.3))
        ax.add_patch(patches.Rectangle((x-3.1, y+1.3), 6.2, 3.8, fill=False, edgecolor="#000000", lw=0.8))
        # Base
        ax.add_patch(patches.Polygon([(x-4.5, y+0.8), (x+4.5, y+0.8), (x+4.0, y-0.4), (x-4.0, y-0.4)],
                                     fill=False, edgecolor="#000000", lw=1.2))
        ax.text(x, y - 2.0, "Laptop", ha='center', va='top', fontfamily=FONT, fontsize=8.5, fontweight='bold')

    def draw_phone(x, y):
        # Body
        ax.add_patch(patches.FancyBboxPatch((x-2.0, y-0.5), 4.0, 7.5, boxstyle="round,pad=0.1,rounding_size=0.4",
                                            fill=False, edgecolor="#000000", lw=1.3))
        # Screen
        ax.add_patch(patches.Rectangle((x-1.6, y+0.6), 3.2, 5.4, fill=False, edgecolor="#000000", lw=0.8))
        # Home button / notch
        ax.plot([x-0.5, x+0.5], [y+6.4, y+6.4], color="#000000", lw=1.0)
        ax.add_patch(patches.Circle((x, y+0.05), 0.35, fill=False, edgecolor="#000000", lw=0.8))
        ax.text(x, y - 2.0, "Mobile Phone", ha='center', va='top', fontfamily=FONT, fontsize=8.5, fontweight='bold')

    def draw_server_rack(x, y):
        # Server Unit 1
        for offset in [4.5, 0.0, -4.5]:
            ax.add_patch(patches.Rectangle((x-5.5, y+offset), 11.0, 3.6, fill=False, edgecolor="#000000", lw=1.3))
            # Drive slots
            for dx in [-4.0, -2.0, 0.0]:
                ax.add_patch(patches.Rectangle((x+dx, y+offset+1.0), 1.5, 1.6, fill=False, edgecolor="#000000", lw=0.8))
            # LED indicators
            ax.add_patch(patches.Circle((x+3.5, y+offset+1.8), 0.3, facecolor="#000000", edgecolor="#000000"))
            ax.add_patch(patches.Circle((x+4.5, y+offset+1.8), 0.3, facecolor="#000000", edgecolor="#000000"))
        ax.text(x, y - 7.0, "Web Server", ha='center', va='top', fontfamily=FONT, fontsize=9.0, fontweight='bold')

    def draw_database(x, y):
        # Three disc cylinders
        for offset in [4.0, 0.0, -4.0]:
            # Cylinder side lines
            ax.plot([x-4.5, x-4.5], [y+offset-1.5, y+offset+1.0], color="#000000", lw=1.3)
            ax.plot([x+4.5, x+4.5], [y+offset-1.5, y+offset+1.0], color="#000000", lw=1.3)
            # Bottom arc
            arc = patches.Arc((x, y+offset-1.5), 9.0, 2.4, theta1=180, theta2=360, edgecolor="#000000", lw=1.3)
            ax.add_patch(arc)
            # Top ellipse
            ellipse = patches.Ellipse((x, y+offset+1.0), 9.0, 2.4, fill=False, edgecolor="#000000", lw=1.3)
            ax.add_patch(ellipse)
        ax.text(x, y - 7.0, "Database Server", ha='center', va='top', fontfamily=FONT, fontsize=9.0, fontweight='bold')

    # Draw Items in Client Tier
    draw_pc(16, 41)
    draw_laptop(16, 26)
    draw_phone(16, 11)

    # Draw Items in Application Tier
    draw_server_rack(48, 27)

    # Draw Items in Data Tier
    draw_database(79.5, 27)

    # Connecting Arrows between Tiers
    # Client to Web Server
    ax.annotate("", xy=(42.5, 34), xytext=(29, 41), arrowprops=dict(arrowstyle="<->", color="#000000", lw=1.3))
    ax.annotate("", xy=(42.5, 27), xytext=(29, 26), arrowprops=dict(arrowstyle="<->", color="#000000", lw=1.3))
    ax.annotate("", xy=(42.5, 20), xytext=(29, 13), arrowprops=dict(arrowstyle="<->", color="#000000", lw=1.3))
    ax.text(32, 28.5, "HTTP / HTTPS", ha='center', va='center', fontfamily=FONT, fontsize=7.5, rotation=90)

    # Web Server to Database Server
    ax.annotate("", xy=(75, 27), xytext=(53.5, 27), arrowprops=dict(arrowstyle="<->", color="#000000", lw=1.3))
    ax.text(64, 28.5, "TCP / IP", ha='center', va='bottom', fontfamily=FONT, fontsize=8.0)

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 6. SDLC PROTOTYPING DIAGRAM - PURE B&W
# =============================================================================
def draw_sdlc_bw(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(8.5, 5.8), dpi=300)
    ax.set_xlim(0, 85)
    ax.set_ylim(0, 58)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    ax.text(42.5, 55.5, "PROTOTYPING MODEL SDLC", ha='center', va='center',
            fontfamily=FONT, fontsize=11, fontweight='bold', color="#000000")

    phases = [
        (1, "1. Requirements\nGathering", 12, 40),
        (2, "2. Quick Design", 32, 40),
        (3, "3. Prototype\nDevelopment", 52, 40),
        (4, "4. User Evaluation", 72, 40),
        (5, "5. Prototype\nRefinement", 52, 16),
        (6, "6. System Testing", 32, 16),
        (7, "7. Deployment &\nMaintenance", 12, 16)
    ]

    for pid, text, cx, cy in phases:
        rect = patches.Rectangle((cx-8, cy-5), 16, 10, facecolor="#FFFFFF", edgecolor="#000000", lw=1.3)
        ax.add_patch(rect)
        ax.text(cx, cy, text, ha='center', va='center', fontfamily=FONT, fontsize=8.2, fontweight='bold')

    # Arrows
    # 1 -> 2 -> 3 -> 4
    ax.annotate("", xy=(24, 40), xytext=(20, 40), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
    ax.annotate("", xy=(44, 40), xytext=(40, 40), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
    ax.annotate("", xy=(64, 40), xytext=(60, 40), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

    # 4 -> 5
    ax.annotate("", xy=(52, 21), xytext=(72, 35),
                arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2, connectionstyle="arc3,rad=-0.15"))
    ax.text(67, 27, "Feedback", fontfamily=FONT, fontsize=7.8)

    # 5 -> 3 (Iteration loop)
    ax.annotate("", xy=(52, 35), xytext=(52, 21),
                arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
    ax.text(53, 28, "Revise", fontfamily=FONT, fontsize=7.8)

    # 5 -> 6 (Approved)
    ax.annotate("", xy=(40, 16), xytext=(44, 16), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
    ax.text(42, 17.5, "Approved", ha='center', fontfamily=FONT, fontsize=7.5)

    # 6 -> 7
    ax.annotate("", xy=(20, 16), xytext=(24, 16), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 7. CONCEPTUAL FRAMEWORK (IPO MODEL) - PURE B&W
# =============================================================================
def draw_ipo_bw(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(7.5, 5.0), dpi=300)
    ax.set_xlim(0, 75)
    ax.set_ylim(0, 50)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Three Main Boxes
    bw, bh = 20.0, 34.0
    by = 13.0
    hdr_h = 4.5

    boxes = [
        ("INPUT", 3.0, [
            "• User Account Data",
            "• Household Records",
            "• Resident Information",
            "• Zone / Sitio Designations",
            "• Visit Schedules",
            "• GPS Coordinates",
            "• Patient Vital Signs",
            "• Health Service Requests"
        ]),
        ("PROCESS", 27.5, [
            "• User Authentication",
            "• Role Access Routing",
            "• Household Registration",
            "• Resident Profiling",
            "• Household Head Assignment",
            "• Service Request Processing",
            "• Field Visit Scheduling",
            "• Location Verification",
            "• Report Generation"
        ]),
        ("OUTPUT", 52.0, [
            "Barangay Health Worker\nManagement System\n(BHWMS)\n\n• Centralized Database\n• Resident Portal\n• Field Visit Tracking\n• Digitized Health Forms\n• Summary Reports"
        ])
    ]

    for title, bx, items in boxes:
        # Box frame
        ax.add_patch(patches.Rectangle((bx, by), bw, bh, facecolor="#FFFFFF", edgecolor="#000000", lw=1.4))
        # Header line
        ax.plot([bx, bx + bw], [by + bh - hdr_h, by + bh - hdr_h], color="#000000", lw=1.2)
        ax.text(bx + bw/2, by + bh - hdr_h/2, title, ha='center', va='center', fontfamily=FONT, fontsize=10.0, fontweight='bold')
        # Content
        content = "\n\n".join(items) if isinstance(items, list) else items
        ax.text(bx + 1.2, by + bh - hdr_h - 1.5, content, ha='left', va='top', fontfamily=FONT, fontsize=7.8, linespacing=1.1)

    # Connecting Arrows
    ax.annotate("", xy=(27.5, by + bh/2), xytext=(23.0, by + bh/2), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.3))
    ax.annotate("", xy=(52.0, by + bh/2), xytext=(47.5, by + bh/2), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.3))

    # Evaluation Box at Bottom
    eval_w, eval_h = 69.0, 6.5
    eval_x, eval_y = 3.0, 3.0
    ax.add_patch(patches.Rectangle((eval_x, eval_y), eval_w, eval_h, facecolor="#FFFFFF", edgecolor="#000000", lw=1.3))
    ax.text(eval_x + eval_w/2, eval_y + eval_h/2,
            "SYSTEM EVALUATION\nSoftware Quality Standards (ISO/IEC 25010)",
            ha='center', va='center', fontfamily=FONT, fontsize=8.5, fontweight='bold')

    # Feedback Arrows
    ax.annotate("", xy=(eval_x + eval_w/2, eval_y + eval_h), xytext=(eval_x + eval_w/2, by),
                arrowprops=dict(arrowstyle="<->", color="#000000", lw=1.2))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

if __name__ == '__main__':
    print("Generating pure black & white diagrams with 1 actor per diagram...")

    # 1. Framework & SDLC
    draw_ipo_bw('Documentation/figures/figure1_ipo.png')
    draw_sdlc_bw('Documentation/figures/figure2_sdlc.png')

    # 2. Use Case Diagrams (1 actor per diagram)
    draw_usecase_1actor(
        'Documentation/figures/figure3a_usecase_admin.png',
        "Punong Barangay\n(Administrator)",
        "System Administration",
        [
            "Log in to System",
            "Manage User Accounts",
            "Configure System Settings",
            "View Location Map",
            "Generate Summary Reports",
            "Evaluate System Quality (ISO 25010)"
        ]
    )

    draw_usecase_1actor(
        'Documentation/figures/figure3b_usecase_secretary.png',
        "Barangay Secretary\n(Staff Supervisor)",
        "Staff Supervision & Operations",
        [
            "Log in to System",
            "Assign Health Workers to Zones",
            "Review Resident Service Requests",
            "Schedule Home Visits",
            "View Operational Map",
            "Generate Monthly Reports"
        ]
    )

    draw_usecase_1actor(
        'Documentation/figures/figure3c_usecase_bhw.png',
        "Barangay Health\nWorker (BHW)",
        "Field Operations",
        [
            "Log in to System",
            "View Assigned Zone",
            "Register Household Record",
            "Profile Resident Members",
            "Designate Household Head",
            "Conduct Field Visit with GPS",
            "Record Vital Signs and Notes",
            "Manage Maternal and Child Records"
        ]
    )

    draw_usecase_1actor(
        'Documentation/figures/figure3d_usecase_resident.png',
        "Barangay Resident\n(Registered User)",
        "Resident Health Portal",
        [
            "Register Resident Account",
            "Log in to Resident Portal",
            "View Barangay Health Notices",
            "Update Household Location",
            "Submit Health Service Request",
            "Track Service Request Status"
        ]
    )

    # 3. Activity Diagrams (1 actor per diagram)
    draw_activity_single_role(
        'Documentation/figures/figure4a_activity_admin.png',
        "ACTIVITY DIAGRAM: ADMINISTRATOR WORKFLOW",
        [
            "Log in to Management Console",
            "Open User Account Management",
            "Configure System Settings and Roles",
            "Monitor Health Center Operations on Map",
            "Generate Consolidated Health Reports",
            "Conduct ISO 25010 System Quality Evaluation"
        ]
    )

    draw_activity_single_role(
        'Documentation/figures/figure4b_activity_secretary.png',
        "ACTIVITY DIAGRAM: BARANGAY SECRETARY WORKFLOW",
        [
            "Log in to Management Console",
            "Assign Health Workers to Designated Zones",
            "Review Incoming Resident Service Requests",
            "Schedule and Dispatch Field Visits",
            "Inspect Real-Time Field Activity on Map",
            "Compile and Print Monthly Summary Reports"
        ]
    )

    draw_activity_single_role(
        'Documentation/figures/figure4c_activity_bhw.png',
        "ACTIVITY DIAGRAM: HEALTH WORKER FIELD WORKFLOW",
        [],
        decision=(
            [
                "Log in to Field Operations Screen",
                "Open Assigned Zone and Sitio Tasks",
                "Register Household with Coordinates",
                "Profile Residents and Designate Head",
                "Arrive at Household for Scheduled Visit",
                "Capture Location Coordinates via Device"
            ],
            "Proximity\nValid?",
            "Record Vital Signs &\nSubmit Verified Visit Log",
            "Flag Location Discrepancy &\nSubmit for Review",
            "Update Visit Schedule to Completed Status"
        )
    )

    draw_activity_single_role(
        'Documentation/figures/figure4d_activity_resident.png',
        "ACTIVITY DIAGRAM: RESIDENT SERVICE REQUEST WORKFLOW",
        [
            "Log in to Resident Health Portal",
            "View Health Advisories and Schedules",
            "Open Health Service Request Form",
            "Select Service Type and Enter Health Concerns",
            "Attach Household Location Coordinates",
            "Submit Request to Barangay Health Station",
            "Monitor Request Status in Personal Dashboard"
        ]
    )

    # 4. Class Diagram (Pure B&W)
    draw_class_diagram_bw('Documentation/figures/figure5_class.png')

    # 5. Sequence Diagrams (1 actor per diagram)
    draw_sequence_single_role(
        'Documentation/figures/figure6a_sequence_admin.png',
        "SEQUENCE DIAGRAM: ADMINISTRATOR WORKFLOW",
        [
            ("Administrator", 14),
            ("Web Interface", 38),
            ("Admin Controller", 60),
            ("Database", 78)
        ],
        [
            (48, 14, 38, "1: Log in with credentials", "->"),
            (43, 38, 60, "2: Submit user account data", "->"),
            (38, 60, 78, "3: Insert user record", "->"),
            (33, 78, 60, "4: Account created", "-->"),
            (28, 14, 38, "5: Request summary report", "->"),
            (23, 38, 60, "6: Execute report query", "->"),
            (18, 60, 78, "7: Fetch aggregated records", "->"),
            (13, 78, 38, "8: Render printable report", "-->")
        ]
    )

    draw_sequence_single_role(
        'Documentation/figures/figure6b_sequence_secretary.png',
        "SEQUENCE DIAGRAM: BARANGAY SECRETARY WORKFLOW",
        [
            ("Secretary", 14),
            ("Web Interface", 38),
            ("Operations Controller", 60),
            ("Database", 78)
        ],
        [
            (48, 14, 38, "1: Log in to operations screen", "->"),
            (43, 38, 60, "2: Submit worker zone assignment", "->"),
            (38, 60, 78, "3: Store assignment record", "->"),
            (33, 78, 60, "4: Assignment confirmed", "-->"),
            (28, 14, 38, "5: Fetch pending visit requests", "->"),
            (23, 38, 60, "6: Schedule home visit", "->"),
            (18, 60, 78, "7: Insert visit schedule", "->"),
            (13, 78, 38, "8: Display dispatch confirmation", "-->")
        ]
    )

    draw_sequence_single_role(
        'Documentation/figures/figure6c_sequence_bhw.png',
        "SEQUENCE DIAGRAM: HEALTH WORKER FIELD VISIT",
        [
            ("Health Worker", 12),
            ("Mobile Interface", 32),
            ("Visit Controller", 52),
            ("Location Verifier", 68),
            ("Database", 80)
        ],
        [
            (49, 12, 32, "1: Arrive at home & open visit form", "->"),
            (44, 32, 32, "2: Read device coordinates", "self"),
            (39, 32, 52, "3: Submit vitals & coordinates", "->"),
            (34, 52, 68, "4: Verify distance to household", "->"),
            (29, 68, 52, "5: Return validation result", "-->"),
            (24, 52, 80, "6: Store visit log & update schedule", "->"),
            (19, 80, 52, "7: Confirm record saved", "-->"),
            (14, 52, 32, "8: Update map and schedule", "-->"),
            (9, 32, 12, "9: Display visit completed", "->")
        ]
    )

    draw_sequence_single_role(
        'Documentation/figures/figure6d_sequence_resident.png',
        "SEQUENCE DIAGRAM: RESIDENT SERVICE REQUEST",
        [
            ("Resident", 14),
            ("Resident Portal", 38),
            ("Request Controller", 60),
            ("Database", 78)
        ],
        [
            (48, 14, 38, "1: Log in to personal portal", "->"),
            (43, 38, 38, "2: View barangay health notices", "self"),
            (38, 14, 38, "3: Fill out service request form", "->"),
            (33, 38, 60, "4: Submit request with location", "->"),
            (28, 60, 78, "5: Insert service request", "->"),
            (23, 78, 60, "6: Request saved (ID)", "-->"),
            (18, 60, 38, "7: Enqueue request confirmation", "-->"),
            (13, 38, 14, "8: Display status as 'Pending'", "->")
        ]
    )

    # 6. System Architecture (Pure B&W with simplified object names)
    draw_system_architecture_bw('Documentation/figures/figure7_architecture.png')

    print("All pure black & white diagrams generated successfully!")

