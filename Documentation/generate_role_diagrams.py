# -*- coding: utf-8 -*-
"""
Generate All UML Diagrams per User Role for BHWMS
- Formats: High-Resolution 300 DPI PNG and SVG
- Typography: Times New Roman, bold titles, clean generalized symbols and objects
- Standard UML representations: Actors, Use Case Ovals, Swimlanes, Lifelines, Classes
"""
import os
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.patches as patches
from matplotlib.path import Path

os.makedirs('Documentation/figures', exist_ok=True)
FONT_FAMILY = 'Times New Roman'

# =============================================================================
# 1. USE CASE DIAGRAM - ADMIN & SECRETARY
# =============================================================================
def draw_usecase_admin(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(9.0, 6.2), dpi=300)
    ax.set_xlim(0, 90)
    ax.set_ylim(0, 62)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Boundary Box
    rect_box = patches.FancyBboxPatch(
        (22, 4), 64, 54, boxstyle="round,pad=0.2,rounding_size=0.6",
        facecolor="#FBFBFB", edgecolor="#2C3E50", linewidth=1.5
    )
    ax.add_patch(rect_box)
    ax.text(54, 55.5, "Barangay Health Worker Management System (Admin & Secretary)",
            ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=11, fontweight='bold', color="#2C3E50")

    # Helper for Stick Figure Actor
    def draw_actor(x, y, label):
        # Head
        circle = patches.Circle((x, y + 4.2), 1.5, facecolor="#FFFFFF", edgecolor="#1A252F", lw=1.5)
        ax.add_patch(circle)
        # Body
        ax.plot([x, x], [y + 2.7, y - 0.5], color="#1A252F", lw=1.8)
        # Arms
        ax.plot([x - 2.8, x + 2.8], [y + 1.8, y + 1.8], color="#1A252F", lw=1.8)
        # Legs
        ax.plot([x, x - 2.2], [y - 0.5, y - 3.8], color="#1A252F", lw=1.8)
        ax.plot([x, x + 2.2], [y - 0.5, y - 3.8], color="#1A252F", lw=1.8)
        # Label
        ax.text(x, y - 6.2, label, ha='center', va='top', fontfamily=FONT_FAMILY, fontsize=9.5, fontweight='bold', color="#1A252F")

    draw_actor(10, 42, "Punong Barangay\n(Administrator)")
    draw_actor(10, 18, "Barangay Secretary\n(Staff Supervisor)")

    use_cases = [
        (1, "Authenticate & Sign In", 38, 48),
        (2, "Manage User Accounts & Roles", 66, 48),
        (3, "Configure Barangay Settings", 38, 38),
        (4, "Assign BHW to Zone & Sitio", 66, 38),
        (5, "Review Resident Visit Requests", 38, 28),
        (6, "Dispatch & Schedule Home Visits", 66, 28),
        (7, "Monitor Interactive GIS Map", 38, 18),
        (8, "Generate Healthcare Summary Reports", 66, 18),
        (9, "Conduct ISO 25010 System Evaluation", 52, 8),
    ]

    uc_centers = {}
    for uid, title, cx, cy in use_cases:
        ellipse = patches.Ellipse(
            (cx, cy), 23, 6.2, facecolor="#EBF5FB", edgecolor="#2980B9", linewidth=1.3
        )
        ax.add_patch(ellipse)
        ax.text(cx, cy, title, ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.8, color="#1B4F72")
        uc_centers[uid] = (cx, cy)

    # Actor Connections: Admin (x=10, y=42)
    admin_targets = [1, 2, 3, 4, 7, 8, 9]
    for tid in admin_targets:
        tx, ty = uc_centers[tid]
        ax.annotate("", xy=(tx - 11, ty), xytext=(13.5, 42),
                    arrowprops=dict(arrowstyle="-", color="#2C3E50", lw=1.1))

    # Actor Connections: Secretary (x=10, y=18)
    sec_targets = [1, 4, 5, 6, 7, 8, 9]
    for tid in sec_targets:
        tx, ty = uc_centers[tid]
        ax.annotate("", xy=(tx - 11, ty), xytext=(13.5, 18),
                    arrowprops=dict(arrowstyle="-", color="#2C3E50", lw=1.1))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 2. USE CASE DIAGRAM - BARANGAY HEALTH WORKER (BHW)
# =============================================================================
def draw_usecase_bhw(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(9.0, 6.2), dpi=300)
    ax.set_xlim(0, 90)
    ax.set_ylim(0, 62)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Boundary Box
    rect_box = patches.FancyBboxPatch(
        (22, 4), 64, 54, boxstyle="round,pad=0.2,rounding_size=0.6",
        facecolor="#FBFBFB", edgecolor="#1E8449", linewidth=1.5
    )
    ax.add_patch(rect_box)
    ax.text(54, 55.5, "Barangay Health Worker Management System (Field Operations)",
            ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=11, fontweight='bold', color="#1E8449")

    # BHW Actor
    circle = patches.Circle((10, 34.2), 1.6, facecolor="#FFFFFF", edgecolor="#145A32", lw=1.5)
    ax.add_patch(circle)
    ax.plot([10, 10], [32.6, 28.5], color="#145A32", lw=1.8)
    ax.plot([7.0, 13.0], [31.0, 31.0], color="#145A32", lw=1.8)
    ax.plot([10, 7.6], [28.5, 24.5], color="#145A32", lw=1.8)
    ax.plot([10, 12.4], [28.5, 24.5], color="#145A32", lw=1.8)
    ax.text(10, 22.0, "Barangay Health\nWorker (BHW)", ha='center', va='top',
            fontfamily=FONT_FAMILY, fontsize=9.5, fontweight='bold', color="#145A32")

    use_cases = [
        (1, "Authenticate via Unified Portal", 38, 47),
        (2, "View Assigned Zone & Sitio", 66, 47),
        (3, "Register Household Record", 38, 37),
        (4, "Profile Household Residents", 66, 37),
        (5, "Designate Household Head", 38, 27),
        (6, "Execute Scheduled Home Visit", 66, 27),
        (7, "Capture GPS & Verify Proximity", 38, 17),
        (8, "Record Vital Signs & Visit Log", 66, 17),
        (9, "Maintain Maternal & Vaccine Trackers", 52, 8),
    ]

    uc_centers = {}
    for uid, title, cx, cy in use_cases:
        ellipse = patches.Ellipse(
            (cx, cy), 23, 6.2, facecolor="#EAFAF1", edgecolor="#27AE60", linewidth=1.3
        )
        ax.add_patch(ellipse)
        ax.text(cx, cy, title, ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.8, color="#0E6251")
        uc_centers[uid] = (cx, cy)

    # Actor Connections
    for tid in range(1, 10):
        tx, ty = uc_centers[tid]
        ax.annotate("", xy=(tx - 11, ty), xytext=(13.8, 30.5),
                    arrowprops=dict(arrowstyle="-", color="#145A32", lw=1.1))

    # Include relationships (stereotypes)
    ax.annotate("<<include>>", xy=(uc_centers[4][0], uc_centers[4][1]-3.1), xytext=(uc_centers[5][0]+5, uc_centers[5][1]+3.1),
                ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=7.5, color="#7D6608")

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 3. USE CASE DIAGRAM - BARANGAY RESIDENT
# =============================================================================
def draw_usecase_resident(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(9.0, 6.2), dpi=300)
    ax.set_xlim(0, 90)
    ax.set_ylim(0, 62)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Boundary Box
    rect_box = patches.FancyBboxPatch(
        (22, 4), 64, 54, boxstyle="round,pad=0.2,rounding_size=0.6",
        facecolor="#FBFBFB", edgecolor="#7D3C98", linewidth=1.5
    )
    ax.add_patch(rect_box)
    ax.text(54, 55.5, "Barangay Health Worker Management System (Resident Portal)",
            ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=11, fontweight='bold', color="#7D3C98")

    # Resident Actor
    circle = patches.Circle((10, 34.2), 1.6, facecolor="#FFFFFF", edgecolor="#512E5F", lw=1.5)
    ax.add_patch(circle)
    ax.plot([10, 10], [32.6, 28.5], color="#512E5F", lw=1.8)
    ax.plot([7.0, 13.0], [31.0, 31.0], color="#512E5F", lw=1.8)
    ax.plot([10, 7.6], [28.5, 24.5], color="#512E5F", lw=1.8)
    ax.plot([10, 12.4], [28.5, 24.5], color="#512E5F", lw=1.8)
    ax.text(10, 22.0, "Barangay Resident\n(Registered User)", ha='center', va='top',
            fontfamily=FONT_FAMILY, fontsize=9.5, fontweight='bold', color="#512E5F")

    use_cases = [
        (1, "Register Resident Account", 38, 47),
        (2, "Authenticate via Unified Portal", 66, 47),
        (3, "Access Personal Health Portal", 38, 35),
        (4, "View Health Notices & Schedules", 66, 35),
        (5, "Update Household Geolocation", 38, 23),
        (6, "Submit Health Visit Request", 66, 23),
        (7, "Track Status of Visit Requests", 52, 11),
    ]

    uc_centers = {}
    for uid, title, cx, cy in use_cases:
        ellipse = patches.Ellipse(
            (cx, cy), 23, 6.2, facecolor="#F4ECF7", edgecolor="#8E44AD", linewidth=1.3
        )
        ax.add_patch(ellipse)
        ax.text(cx, cy, title, ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.8, color="#512E5F")
        uc_centers[uid] = (cx, cy)

    # Actor Connections
    for tid in range(1, 8):
        tx, ty = uc_centers[tid]
        ax.annotate("", xy=(tx - 11, ty), xytext=(13.8, 30.5),
                    arrowprops=dict(arrowstyle="-", color="#512E5F", lw=1.1))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 4. ACTIVITY DIAGRAM - BARANGAY RESIDENT
# =============================================================================
def draw_activity_resident(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(6.5, 8.5), dpi=300)
    ax.set_xlim(0, 65)
    ax.set_ylim(0, 85)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Title
    ax.text(32.5, 82.5, "ACTIVITY DIAGRAM: RESIDENT SERVICE REQUEST WORKFLOW",
            ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=10.5, fontweight='bold', color="#2C3E50")

    # Start Node
    start_c = patches.Circle((32.5, 78.5), 1.3, facecolor="#000000", edgecolor="#000000")
    ax.add_patch(start_c)

    nodes = [
        (1, "Access Unified Login Gateway", 72.0),
        (2, "Enter Registered Email / Phone & Password", 64.0),
        (3, "Route to Resident Health Portal", 56.0),
        (4, "Navigate to Health Service Request Screen", 48.0),
        (5, "Select Health Service & Attach Location Coordinates", 40.0),
        (6, "Submit Home Visit Request", 32.0),
        (7, "System Validates & Enqueues Request in Zone Queue", 24.0),
        (8, "Track Real-Time Status in Resident Dashboard", 16.0),
    ]

    for nid, text, y in nodes:
        rect = patches.FancyBboxPatch(
            (7.5, y - 2.8), 50, 5.6, boxstyle="round,pad=0.2,rounding_size=0.8",
            facecolor="#F4ECF7", edgecolor="#8E44AD", linewidth=1.2
        )
        ax.add_patch(rect)
        ax.text(32.5, y, text, ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.8, color="#2C3E50")

    # Connect with arrows
    ax.annotate("", xy=(32.5, 74.8), xytext=(32.5, 77.2), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
    for i in range(len(nodes) - 1):
        y_curr = nodes[i][2] - 2.8
        y_next = nodes[i+1][2] + 2.8
        ax.annotate("", xy=(32.5, y_next), xytext=(32.5, y_curr), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

    # Stop Node
    stop_outer = patches.Circle((32.5, 7.5), 1.5, facecolor="#FFFFFF", edgecolor="#000000", lw=1.5)
    stop_inner = patches.Circle((32.5, 7.5), 1.0, facecolor="#000000", edgecolor="#000000")
    ax.add_patch(stop_outer)
    ax.add_patch(stop_inner)
    ax.annotate("", xy=(32.5, 9.0), xytext=(32.5, 13.2), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 5. ACTIVITY DIAGRAM - BARANGAY HEALTH WORKER (BHW)
# =============================================================================
def draw_activity_bhw(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(7.5, 9.5), dpi=300)
    ax.set_xlim(0, 75)
    ax.set_ylim(0, 95)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Title
    ax.text(37.5, 92.5, "ACTIVITY DIAGRAM: BHW PROFILING & VISIT EXECUTION",
            ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=10.5, fontweight='bold', color="#145A32")

    # Start Node
    start_c = patches.Circle((37.5, 88.5), 1.3, facecolor="#000000", edgecolor="#000000")
    ax.add_patch(start_c)

    # Sequence of action states
    nodes = [
        (1, "Sign In via Unified Portal with BHW Credentials", 83.0),
        (2, "Open Assigned Zone / Sitio Operations Dashboard", 75.0),
        (3, "Register Household Record with GPS Coordinates & Sanitation", 67.0),
        (4, "Add & Profile Residents under Household and Designate Head", 59.0),
        (5, "Select Scheduled Field Visit and Travel to Household", 51.0),
        (6, "Capture Device GPS Location at Household Location", 43.0),
    ]

    for nid, text, y in nodes:
        rect = patches.FancyBboxPatch(
            (9.0, y - 2.6), 57, 5.2, boxstyle="round,pad=0.2,rounding_size=0.8",
            facecolor="#EAFAF1", edgecolor="#27AE60", linewidth=1.2
        )
        ax.add_patch(rect)
        ax.text(37.5, y, text, ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.6, color="#145A32")

    ax.annotate("", xy=(37.5, 85.6), xytext=(37.5, 87.2), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
    for i in range(len(nodes) - 1):
        ax.annotate("", xy=(37.5, nodes[i+1][2] + 2.6), xytext=(37.5, nodes[i][2] - 2.6),
                    arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

    # Decision Diamond: GPS Proximity Check
    dia_x, dia_y = 37.5, 33.5
    diamond = patches.Polygon([
        (dia_x, dia_y + 3.2), (dia_x + 9, dia_y), (dia_x, dia_y - 3.2), (dia_x - 9, dia_y)
    ], facecolor="#FEF9E7", edgecolor="#D4AC0D", lw=1.3)
    ax.add_patch(diamond)
    ax.text(dia_x, dia_y, "Proximity\nValid?", ha='center', va='center',
            fontfamily=FONT_FAMILY, fontsize=7.8, fontweight='bold', color="#7D6608")
    ax.annotate("", xy=(dia_x, dia_y + 3.2), xytext=(dia_x, 40.4), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

    # Branch Yes: Left/Center -> Record Vitals & Submit Log
    rect_yes = patches.FancyBboxPatch(
        (5.0, 21.0), 32, 5.0, boxstyle="round,pad=0.2,rounding_size=0.8",
        facecolor="#EAFAF1", edgecolor="#27AE60", linewidth=1.2
    )
    ax.add_patch(rect_yes)
    ax.text(21.0, 23.5, "Record Vitals & Health Notes\nSubmit Verified Visit Log",
            ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.0, color="#145A32")

    # Branch No: Right -> Flag for Supervisor Review
    rect_no = patches.FancyBboxPatch(
        (41.0, 21.0), 29, 5.0, boxstyle="round,pad=0.2,rounding_size=0.8",
        facecolor="#FDEDEC", edgecolor="#E74C3C", linewidth=1.2
    )
    ax.add_patch(rect_no)
    ax.text(55.5, 23.5, "Flag Exceeded Radius\nSubmit for Admin Review",
            ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.0, color="#78281F")

    # Arrows from Decision
    ax.annotate("", xy=(21.0, 26.0), xytext=(dia_x - 9, dia_y),
                arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
    ax.text(24.0, 31.0, "[Yes: <=100m]", fontfamily=FONT_FAMILY, fontsize=7.5, color="#1E8449", fontweight='bold')

    ax.annotate("", xy=(55.5, 26.0), xytext=(dia_x + 9, dia_y),
                arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
    ax.text(49.0, 31.0, "[No: >100m]", fontfamily=FONT_FAMILY, fontsize=7.5, color="#C0392B", fontweight='bold')

    # Merge into completion
    rect_done = patches.FancyBboxPatch(
        (15.0, 11.5), 45, 5.0, boxstyle="round,pad=0.2,rounding_size=0.8",
        facecolor="#EBF5FB", edgecolor="#2980B9", linewidth=1.2
    )
    ax.add_patch(rect_done)
    ax.text(37.5, 14.0, "Update Visit Schedule to Completed & Plot Marker on Map",
            ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.2, color="#1B4F72")

    ax.annotate("", xy=(30.0, 16.5), xytext=(21.0, 21.0), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
    ax.annotate("", xy=(45.0, 16.5), xytext=(55.5, 21.0), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

    # Stop Node
    stop_outer = patches.Circle((37.5, 5.0), 1.5, facecolor="#FFFFFF", edgecolor="#000000", lw=1.5)
    stop_inner = patches.Circle((37.5, 5.0), 1.0, facecolor="#000000", edgecolor="#000000")
    ax.add_patch(stop_outer)
    ax.add_patch(stop_inner)
    ax.annotate("", xy=(37.5, 6.5), xytext=(37.5, 11.5), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 6. ACTIVITY DIAGRAM - ADMINISTRATOR & SECRETARY
# =============================================================================
def draw_activity_admin(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(6.5, 8.5), dpi=300)
    ax.set_xlim(0, 65)
    ax.set_ylim(0, 85)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Title
    ax.text(32.5, 82.5, "ACTIVITY DIAGRAM: ADMIN & SECRETARY WORKFLOW",
            ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=10.5, fontweight='bold', color="#2C3E50")

    # Start Node
    start_c = patches.Circle((32.5, 78.5), 1.3, facecolor="#000000", edgecolor="#000000")
    ax.add_patch(start_c)

    nodes = [
        (1, "Sign In via Unified Portal with Admin / Secretary Role", 72.0),
        (2, "Manage User Accounts & BHW Zone / Sitio Assignments", 64.0),
        (3, "Review Incoming Resident Health Service Requests", 56.0),
        (4, "Dispatch & Schedule Home Visit to Assigned Zone BHW", 48.0),
        (5, "Monitor Interactive GIS Map with Visit Locations & Radii", 40.0),
        (6, "Review Digitized Maternal & Child Immunization Trackers", 32.0),
        (7, "Generate & Print Monthly Health Center Summary Reports", 24.0),
        (8, "Conduct ISO 25010 Software Quality System Evaluation", 16.0),
    ]

    for nid, text, y in nodes:
        rect = patches.FancyBboxPatch(
            (7.0, y - 2.8), 51, 5.6, boxstyle="round,pad=0.2,rounding_size=0.8",
            facecolor="#EBF5FB", edgecolor="#2980B9", linewidth=1.2
        )
        ax.add_patch(rect)
        ax.text(32.5, y, text, ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.6, color="#1B4F72")

    ax.annotate("", xy=(32.5, 74.8), xytext=(32.5, 77.2), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))
    for i in range(len(nodes) - 1):
        y_curr = nodes[i][2] - 2.8
        y_next = nodes[i+1][2] + 2.8
        ax.annotate("", xy=(32.5, y_next), xytext=(32.5, y_curr), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

    # Stop Node
    stop_outer = patches.Circle((32.5, 7.5), 1.5, facecolor="#FFFFFF", edgecolor="#000000", lw=1.5)
    stop_inner = patches.Circle((32.5, 7.5), 1.0, facecolor="#000000", edgecolor="#000000")
    ax.add_patch(stop_outer)
    ax.add_patch(stop_inner)
    ax.annotate("", xy=(32.5, 9.0), xytext=(32.5, 13.2), arrowprops=dict(arrowstyle="->", color="#000000", lw=1.2))

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 7. SEQUENCE DIAGRAM - BARANGAY RESIDENT
# =============================================================================
def draw_sequence_resident(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(8.5, 6.2), dpi=300)
    ax.set_xlim(0, 85)
    ax.set_ylim(0, 62)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Lifeline Lifespans
    lifelines = [
        ("Resident\n(Actor)", 12, "#512E5F"),
        ("Resident Portal UI\n(portal_resident.php)", 33, "#2C3E50"),
        ("Service Controller\n(request.php)", 56, "#2C3E50"),
        ("Database\n(MySQL)", 76, "#1A5276")
    ]

    for name, x, col in lifelines:
        box = patches.FancyBboxPatch(
            (x - 8, 54), 16, 6.0, boxstyle="round,pad=0.1,rounding_size=0.4",
            facecolor="#F4ECF7" if "Resident" in name else "#EAECEE", edgecolor=col, lw=1.2
        )
        ax.add_patch(box)
        ax.text(x, 57, name, ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.2, fontweight='bold', color=col)
        # Lifeline dash
        ax.plot([x, x], [54, 6], linestyle="--", color="#7F8C8D", lw=1.0)

    # Sequence Messages
    msgs = [
        (48, 12, 33, "1: Access Portal & Open Request Form", "->"),
        (42, 33, 56, "2: POST Service Request & GPS Coords", "->"),
        (36, 56, 76, "3: Validate Resident Session & Insert Record", "->"),
        (30, 76, 56, "4: Confirm Record Created (ID)", "-->"),
        (24, 56, 33, "5: Return Success & Enqueue Confirmation", "-->"),
        (18, 33, 12, "6: Display Visit Status as 'Pending'", "->"),
        (12, 12, 33, "7: Monitor Visit Progress / BHW Update", "->")
    ]

    for y, x1, x2, label, style in msgs:
        ax.annotate("", xy=(x2, y), xytext=(x1, y),
                    arrowprops=dict(arrowstyle="->" if style=="->" else "-|>",
                                    linestyle="solid" if style=="->" else "dashed",
                                    color="#2C3E50", lw=1.1))
        mid_x = (x1 + x2) / 2
        ax.text(mid_x, y + 1.2, label, ha='center', va='bottom', fontfamily=FONT_FAMILY, fontsize=7.8, color="#1B4F72")

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 8. SEQUENCE DIAGRAM - BARANGAY HEALTH WORKER (BHW)
# =============================================================================
def draw_sequence_bhw(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(9.2, 6.4), dpi=300)
    ax.set_xlim(0, 92)
    ax.set_ylim(0, 64)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    lifelines = [
        ("Barangay Health Worker\n(Field Staff)", 11, "#145A32"),
        ("Mobile Browser UI\n(Responsive Form)", 29, "#2C3E50"),
        ("VisitLog Controller\n(visit_logs/create.php)", 49, "#2C3E50"),
        ("GeoLocation Engine\n(Haversine Verification)", 69, "#B7950B"),
        ("Database\n(MySQL)", 85, "#1A5276")
    ]

    for name, x, col in lifelines:
        box = patches.FancyBboxPatch(
            (x - 7.5, 56), 15, 6.0, boxstyle="round,pad=0.1,rounding_size=0.4",
            facecolor="#EAFAF1" if "Worker" in name else "#EAECEE", edgecolor=col, lw=1.2
        )
        ax.add_patch(box)
        ax.text(x, 59, name, ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=7.8, fontweight='bold', color=col)
        ax.plot([x, x], [56, 5], linestyle="--", color="#7F8C8D", lw=1.0)

    msgs = [
        (50, 11, 29, "1: Open Visit Form & Arrive at Household", "->"),
        (45, 29, 29, "2: HTML5 Geolocation API Captures GPS", "self"),
        (40, 29, 49, "3: POST Visit Vitals & Captured Coordinates", "->"),
        (35, 49, 69, "4: calculateDistance(currCoords, householdCoords)", "->"),
        (30, 69, 49, "5: Return Proximity Verification (<=100m Valid)", "-->"),
        (25, 49, 85, "6: INSERT INTO visit_logs & UPDATE visit_schedules", "->"),
        (20, 85, 49, "7: Return Confirmation & Log ID", "-->"),
        (15, 49, 29, "8: Render Updated Status & Map Pin", "-->"),
        (10, 29, 11, "9: Display 'Visit Successfully Completed'", "->")
    ]

    for item in msgs:
        if item[4] == "self":
            y, x1, x2, label, _ = item
            ax.annotate("", xy=(x1, y - 2.5), xytext=(x1, y),
                        arrowprops=dict(arrowstyle="->", color="#2C3E50", lw=1.1,
                                        connectionstyle="arc,angleA=0,armA=12,angleB=90,armB=10,rad=3"))
            ax.text(x1 + 6.5, y - 1.2, label, ha='left', va='center', fontfamily=FONT_FAMILY, fontsize=7.5, color="#1B4F72")
        else:
            y, x1, x2, label, style = item
            ax.annotate("", xy=(x2, y), xytext=(x1, y),
                        arrowprops=dict(arrowstyle="->" if style=="->" else "-|>",
                                        linestyle="solid" if style=="->" else "dashed",
                                        color="#2C3E50", lw=1.1))
            mid_x = (x1 + x2) / 2
            ax.text(mid_x, y + 1.2, label, ha='center', va='bottom', fontfamily=FONT_FAMILY, fontsize=7.5, color="#1B4F72")

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 9. SEQUENCE DIAGRAM - ADMINISTRATOR & SECRETARY
# =============================================================================
def draw_sequence_admin(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(8.8, 6.2), dpi=300)
    ax.set_xlim(0, 88)
    ax.set_ylim(0, 62)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    lifelines = [
        ("Admin / Secretary\n(Barangay Staff)", 12, "#1B4F72"),
        ("Admin Dashboard UI\n(admin/index.php)", 33, "#2C3E50"),
        ("Admin Controller\n(Native PHP Module)", 55, "#2C3E50"),
        ("Database\n(MySQL)", 77, "#1A5276")
    ]

    for name, x, col in lifelines:
        box = patches.FancyBboxPatch(
            (x - 8, 54), 16, 6.0, boxstyle="round,pad=0.1,rounding_size=0.4",
            facecolor="#EBF5FB" if "Admin" in name else "#EAECEE", edgecolor=col, lw=1.2
        )
        ax.add_patch(box)
        ax.text(x, 57, name, ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=8.0, fontweight='bold', color=col)
        ax.plot([x, x], [54, 6], linestyle="--", color="#7F8C8D", lw=1.0)

    msgs = [
        (48, 12, 33, "1: Assign BHW to Specific Zone / Sitio", "->"),
        (42, 33, 55, "2: POST Assignment Record (user_id, zone_sitio)", "->"),
        (36, 55, 77, "3: INSERT INTO bhw_assignments", "->"),
        (30, 77, 55, "4: Assignment Stored Successfully", "-->"),
        (24, 12, 33, "5: Request Monthly Health Summary Report", "->"),
        (18, 33, 55, "6: Execute Aggregation Query (Households, Visits)", "->"),
        (12, 55, 77, "7: SELECT Aggregated Demographics & Vitals", "->"),
        (7, 77, 33, "8: Return Aggregated Data & Render Printable Report", "-->")
    ]

    for y, x1, x2, label, style in msgs:
        ax.annotate("", xy=(x2, y), xytext=(x1, y),
                    arrowprops=dict(arrowstyle="->" if style=="->" else "-|>",
                                    linestyle="solid" if style=="->" else "dashed",
                                    color="#2C3E50", lw=1.1))
        mid_x = (x1 + x2) / 2
        ax.text(mid_x, y + 1.2, label, ha='center', va='bottom', fontfamily=FONT_FAMILY, fontsize=7.6, color="#1B4F72")

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

# =============================================================================
# 10. CLASS DIAGRAM (UPDATED WITH LATEST DATABASE SCHEMA)
# =============================================================================
def draw_class_diagram(output_png, output_svg=None):
    fig, ax = plt.subplots(figsize=(10.0, 7.5), dpi=300)
    ax.set_xlim(0, 100)
    ax.set_ylim(0, 75)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')

    # Title
    ax.text(50, 72.5, "CLASS DIAGRAM: BARANGAY HEALTH WORKER MANAGEMENT SYSTEM",
            ha='center', va='center', fontfamily=FONT_FAMILY, fontsize=11, fontweight='bold', color="#2C3E50")

    def draw_uml_class(x, y, w, h, class_name, attributes):
        # Class container
        rect = patches.FancyBboxPatch(
            (x, y), w, h, boxstyle="round,pad=0.0,rounding_size=0.4",
            facecolor="#FFFFFF", edgecolor="#2C3E50", lw=1.3
        )
        ax.add_patch(rect)
        # Header
        hdr_h = 3.2
        hdr_rect = patches.FancyBboxPatch(
            (x, y + h - hdr_h), w, hdr_h, boxstyle="round,pad=0.0,rounding_size=0.4",
            facecolor="#EAEDED", edgecolor="#2C3E50", lw=1.3
        )
        ax.add_patch(hdr_rect)
        ax.text(x + w/2, y + h - hdr_h/2, class_name, ha='center', va='center',
                fontfamily=FONT_FAMILY, fontsize=8.5, fontweight='bold', color="#1B2631")
        # Attributes
        attr_text = "\n".join(attributes)
        ax.text(x + 0.8, y + h - hdr_h - 1.0, attr_text, ha='left', va='top',
                fontfamily=FONT_FAMILY, fontsize=7.2, linespacing=1.1, color="#2C3E50")

    # Classes definition
    draw_uml_class(2, 46, 21, 22, "User", [
        "+ id : int [PK]",
        "+ name : string",
        "+ email : string",
        "+ phone_number : string",
        "+ password : hash",
        "+ role : string",
        "+ is_active : boolean"
    ])

    draw_uml_class(26, 46, 22, 22, "Household", [
        "+ id : int [PK]",
        "+ household_no : string",
        "+ zone_sitio : string",
        "+ water_source : string",
        "+ toilet_type : string",
        "+ latitude : double",
        "+ longitude : double"
    ])

    draw_uml_class(51, 44, 23, 24, "Resident", [
        "+ id : int [PK]",
        "+ household_id : int [FK]",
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

    draw_uml_class(77, 46, 21, 22, "ServiceRequest", [
        "+ id : int [PK]",
        "+ resident_id : int [FK]",
        "+ household_id : int [FK]",
        "+ service_type : string",
        "+ preferred_date : date",
        "+ notes : text",
        "+ status : string"
    ])

    draw_uml_class(2, 14, 21, 24, "BhwAssignment", [
        "+ id : int [PK]",
        "+ user_id : int [FK]",
        "+ zone_sitio : string",
        "+ assigned_at : datetime"
    ])

    draw_uml_class(26, 14, 22, 24, "VisitSchedule", [
        "+ id : int [PK]",
        "+ user_id : int [FK]",
        "+ household_id : int [FK]",
        "+ resident_id : int [FK]",
        "+ scheduled_date : date",
        "+ priority : string",
        "+ status : string"
    ])

    draw_uml_class(51, 14, 23, 24, "VisitLog", [
        "+ id : int [PK]",
        "+ schedule_id : int [FK]",
        "+ user_id : int [FK]",
        "+ resident_id : int [FK]",
        "+ visit_date : datetime",
        "+ blood_pressure : string",
        "+ temperature : float",
        "+ pulse_rate : int",
        "+ remarks : text",
        "+ latitude : double",
        "+ longitude : double"
    ])

    draw_uml_class(77, 14, 21, 24, "BarangaySetting", [
        "+ id : int [PK]",
        "+ barangay_name : string",
        "+ municipality : string",
        "+ province : string",
        "+ center_latitude : double",
        "+ center_longitude : double",
        "+ announcement_text : text"
    ])

    # Connectors
    # User -> BhwAssignment
    ax.plot([12.5, 12.5], [46, 38], color="#2C3E50", lw=1.2)
    ax.text(13.2, 42, "1..*", fontfamily=FONT_FAMILY, fontsize=7.0)

    # Household -> Resident
    ax.plot([48, 51], [57, 57], color="#2C3E50", lw=1.2)
    ax.text(48.5, 58, "1..*", fontfamily=FONT_FAMILY, fontsize=7.0)

    # Resident -> ServiceRequest
    ax.plot([74, 77], [57, 57], color="#2C3E50", lw=1.2)
    ax.text(74.5, 58, "0..*", fontfamily=FONT_FAMILY, fontsize=7.0)

    # Household -> VisitSchedule
    ax.plot([37, 37], [46, 38], color="#2C3E50", lw=1.2)
    ax.text(37.5, 42, "0..*", fontfamily=FONT_FAMILY, fontsize=7.0)

    # VisitSchedule -> VisitLog
    ax.plot([48, 51], [26, 26], color="#2C3E50", lw=1.2)
    ax.text(48.5, 27, "0..1", fontfamily=FONT_FAMILY, fontsize=7.0)

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, format='svg', bbox_inches='tight')
    plt.close()
    print(f"Generated: {output_png}")

if __name__ == '__main__':
    print("Generating updated role-based diagrams...")
    # Use cases
    draw_usecase_admin('Documentation/figures/figure3a_usecase_admin.png', 'Documentation/figures/figure3a_usecase_admin.svg')
    draw_usecase_bhw('Documentation/figures/figure3b_usecase_bhw.png', 'Documentation/figures/figure3b_usecase_bhw.svg')
    draw_usecase_resident('Documentation/figures/figure3c_usecase_resident.png', 'Documentation/figures/figure3c_usecase_resident.svg')

    # Activities
    draw_activity_resident('Documentation/figures/figure4a_activity_resident.png', 'Documentation/figures/figure4a_activity_resident.svg')
    draw_activity_bhw('Documentation/figures/figure4b_activity_bhw.png', 'Documentation/figures/figure4b_activity_bhw.svg')
    draw_activity_admin('Documentation/figures/figure4c_activity_admin.png', 'Documentation/figures/figure4c_activity_admin.svg')

    # Sequences
    draw_sequence_resident('Documentation/figures/figure6a_sequence_resident.png', 'Documentation/figures/figure6a_sequence_resident.svg')
    draw_sequence_bhw('Documentation/figures/figure6b_sequence_bhw.png', 'Documentation/figures/figure6b_sequence_bhw.svg')
    draw_sequence_admin('Documentation/figures/figure6c_sequence_admin.png', 'Documentation/figures/figure6c_sequence_admin.svg')

    # Class
    draw_class_diagram('Documentation/figures/figure5_class.png', 'Documentation/figures/figure5_class.svg')
    print("All role-based diagrams generated successfully!")

