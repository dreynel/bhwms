# -*- coding: utf-8 -*-
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.patches as patches
from matplotlib.path import Path

def draw_system_architecture(output_png, output_svg=None):
    # Designed at 10.0 x 6.5 inches, high-res vector rendering
    fig, ax = plt.subplots(figsize=(10.0, 6.5), dpi=300)
    ax.set_xlim(0, 100)
    ax.set_ylim(0, 65)
    ax.axis('off')

    font_family = 'Times New Roman'

    # Background color
    fig.patch.set_facecolor('#FFFFFF')

    # =========================================================================
    # TIER CONTAINERS (Background Panels)
    # =========================================================================
    # 1. CLIENT TIER PANEL (Left)
    panel_client = patches.FancyBboxPatch(
        (3, 8), 28, 52, boxstyle="round,pad=0.5,rounding_size=1.0",
        facecolor="#F4F9FD", edgecolor="#2B7A78", linewidth=1.5, linestyle="--"
    )
    ax.add_patch(panel_client)
    ax.text(17, 57.5, "CLIENT TIER\n(Presentation Layer)",
            ha='center', va='center', fontfamily=font_family, fontsize=12, fontweight='bold', color="#17252A")

    # 2. NETWORK & APPLICATION TIER PANEL (Center)
    panel_app = patches.FancyBboxPatch(
        (35, 8), 32, 52, boxstyle="round,pad=0.5,rounding_size=1.0",
        facecolor="#F6FDF9", edgecolor="#3AAFA9", linewidth=1.5, linestyle="--"
    )
    ax.add_patch(panel_app)
    ax.text(51, 57.5, "APPLICATION TIER\n(Logic & Web Server Layer)",
            ha='center', va='center', fontfamily=font_family, fontsize=12, fontweight='bold', color="#17252A")

    # 3. DATA TIER PANEL (Right)
    panel_data = patches.FancyBboxPatch(
        (71, 8), 26, 52, boxstyle="round,pad=0.5,rounding_size=1.0",
        facecolor="#FAF7FE", edgecolor="#6C5CE7", linewidth=1.5, linestyle="--"
    )
    ax.add_patch(panel_data)
    ax.text(84, 57.5, "DATA TIER\n(Database Layer)",
            ha='center', va='center', fontfamily=font_family, fontsize=12, fontweight='bold', color="#17252A")

    # =========================================================================
    # VECTOR ICON HELPER FUNCTIONS
    # =========================================================================

    def draw_pc(x, y):
        # Monitor outer frame
        ax.add_patch(patches.FancyBboxPatch((x-3.2, y), 6.4, 4.4, boxstyle="round,pad=0.1,rounding_size=0.2",
                                            facecolor="#2D3436", edgecolor="#1E272E", lw=1.2))
        # Screen
        ax.add_patch(patches.Rectangle((x-2.9, y+0.5), 5.8, 3.5, facecolor="#0984E3", edgecolor="#74B9FF", lw=0.8))
        # Window bar
        ax.add_patch(patches.Rectangle((x-2.9, y+3.4), 5.8, 0.6, facecolor="#0652DD"))
        # Stand neck
        ax.add_patch(patches.Rectangle((x-0.4, y-0.9), 0.8, 0.9, facecolor="#636E72"))
        # Stand base
        ax.add_patch(patches.FancyBboxPatch((x-1.8, y-1.3), 3.6, 0.4, boxstyle="round,pad=0.05,rounding_size=0.1",
                                            facecolor="#2D3436"))
        # Keyboard
        ax.add_patch(patches.FancyBboxPatch((x-2.8, y-2.0), 5.6, 0.5, boxstyle="round,pad=0.05,rounding_size=0.1",
                                            facecolor="#B2BEC3", edgecolor="#636E72", lw=0.6))

    def draw_laptop(x, y):
        # Laptop screen
        ax.add_patch(patches.FancyBboxPatch((x-2.8, y), 5.6, 3.8, boxstyle="round,pad=0.1,rounding_size=0.2",
                                            facecolor="#2D3436", edgecolor="#1E272E", lw=1.2))
        # Screen inner
        ax.add_patch(patches.Rectangle((x-2.5, y+0.4), 5.0, 3.0, facecolor="#00CEC9", edgecolor="#81ECEC", lw=0.6))
        # Base
        ax.add_patch(patches.FancyBboxPatch((x-3.5, y-0.8), 7.0, 0.8, boxstyle="round,pad=0.05,rounding_size=0.15",
                                            facecolor="#636E72", edgecolor="#2D3436", lw=1.0))
        # Trackpad
        ax.add_patch(patches.Rectangle((x-0.8, y-0.7), 1.6, 0.5, facecolor="#B2BEC3"))

    def draw_phone(x, y):
        # Phone body
        ax.add_patch(patches.FancyBboxPatch((x-1.6, y-2.2), 3.2, 5.8, boxstyle="round,pad=0.1,rounding_size=0.4",
                                            facecolor="#2D3436", edgecolor="#1E272E", lw=1.2))
        # Screen
        ax.add_patch(patches.Rectangle((x-1.3, y-1.5), 2.6, 4.4, facecolor="#00B894", edgecolor="#55EFC4", lw=0.6))
        # Camera dot
        ax.add_patch(patches.Circle((x, y+3.2), 0.15, facecolor="#B2BEC3"))
        # Home bar
        ax.add_patch(patches.Rectangle((x-0.6, y-1.9), 1.2, 0.2, facecolor="#B2BEC3"))
        # Map pin icon inside phone
        ax.add_patch(patches.Circle((x, y+0.8), 0.6, facecolor="#E74C3C", edgecolor="#FFFFFF", lw=0.8))
        ax.add_patch(patches.Circle((x, y+0.8), 0.22, facecolor="#FFFFFF"))
        pin_tail = patches.Polygon([[x-0.45, y+0.5], [x+0.45, y+0.5], [x, y-0.2]], closed=True,
                                   facecolor="#E74C3C", edgecolor="#E74C3C", lw=0.5)
        ax.add_patch(pin_tail)

    def draw_router(x, y):
        # Body
        ax.add_patch(patches.FancyBboxPatch((x-3.0, y-1.0), 6.0, 2.0, boxstyle="round,pad=0.1,rounding_size=0.3",
                                            facecolor="#2C3E50", edgecolor="#1A252F", lw=1.2))
        # Antennas
        ax.plot([x-2.0, x-2.8], [y+1.0, y+3.2], color="#2C3E50", lw=2.0)
        ax.plot([x+2.0, x+2.8], [y+1.0, y+3.2], color="#2C3E50", lw=2.0)
        # Antenna tips
        ax.add_patch(patches.Circle((x-2.8, y+3.2), 0.25, facecolor="#E67E22"))
        ax.add_patch(patches.Circle((x+2.8, y+3.2), 0.25, facecolor="#E67E22"))
        # LEDs
        colors = ["#2ECC71", "#2ECC71", "#2ECC71", "#3498DB", "#F1C40F"]
        for i, c in enumerate(colors):
            ax.add_patch(patches.Circle((x-2.0 + i*1.0, y), 0.25, facecolor=c))

    def draw_cloud(x, y):
        # Fluffy cloud composed of circles and a rounded base
        ax.add_patch(patches.Circle((x-1.6, y), 1.5, facecolor="#74B9FF", edgecolor="#0984E3", lw=1.2))
        ax.add_patch(patches.Circle((x+1.6, y), 1.5, facecolor="#74B9FF", edgecolor="#0984E3", lw=1.2))
        ax.add_patch(patches.Circle((x, y+1.0), 2.0, facecolor="#74B9FF", edgecolor="#0984E3", lw=1.2))
        ax.add_patch(patches.Rectangle((x-1.6, y-1.5), 3.2, 2.0, facecolor="#74B9FF"))
        # Cloud label
        ax.text(x, y, "GPS & Leaflet\nCloud API", ha='center', va='center',
                fontfamily=font_family, fontsize=7.5, fontweight='bold', color="#2D3436")

    def draw_server_rack(x, y):
        # Main rack enclosure
        ax.add_patch(patches.FancyBboxPatch((x-4.0, y-5.0), 8.0, 10.0, boxstyle="round,pad=0.1,rounding_size=0.4",
                                            facecolor="#2D3436", edgecolor="#1E272E", lw=1.5))
        # 3 Server blades
        for i in range(3):
            by = y + 2.5 - i*3.2
            ax.add_patch(patches.FancyBboxPatch((x-3.5, by-1.2), 7.0, 2.4, boxstyle="round,pad=0.05,rounding_size=0.2",
                                                facecolor="#34495E", edgecolor="#1ABC9C", lw=1.0))
            # Ventilation slots
            for g in range(5):
                ax.plot([x-2.8 + g*0.7, x-2.8 + g*0.7], [by-0.6, by+0.6], color="#7F8C8D", lw=1.0)
            # Power button & activity LEDs
            ax.add_patch(patches.Circle((x+1.8, by), 0.35, facecolor="#2ECC71"))
            ax.add_patch(patches.Circle((x+2.6, by), 0.25, facecolor="#3498DB"))

    def draw_database(x, y):
        # Database cylinder with 3 layers
        for i in range(3):
            dy = y + 2.2 - i*2.6
            # Lower cylinder body
            ax.add_patch(patches.Rectangle((x-3.5, dy-1.5), 7.0, 1.5, facecolor="#6C5CE7", edgecolor="#4834D4", lw=1.2))
            # Bottom curved cap
            ax.add_patch(patches.Arc((x, dy-1.5), 7.0, 1.8, angle=0, theta1=180, theta2=360, color="#4834D4", lw=1.2))
            # Top cap
            ax.add_patch(patches.Ellipse((x, dy), 7.0, 1.8, facecolor="#A29BFE", edgecolor="#4834D4", lw=1.2))
            # Platter highlight line
            ax.plot([x-3.3, x-3.3], [dy-1.5, dy], color="#4834D4", lw=1.2)
            ax.plot([x+3.3, x+3.3], [dy-1.5, dy], color="#4834D4", lw=1.2)

    # =========================================================================
    # DRAW ICONS ON PANELS
    # =========================================================================

    # 1. CLIENT TIER ICONS
    # Desktop PC (Barangay Hall)
    draw_pc(17, 44)
    ax.text(17, 39.5, "Desktop Computer\n(Barangay Hall - Admin)",
            ha='center', va='center', fontfamily=font_family, fontsize=9.5, fontweight='bold')

    # Laptop (Health Center)
    draw_laptop(10, 27)
    ax.text(10, 22.0, "Laptop / PC\n(Health Center)",
            ha='center', va='center', fontfamily=font_family, fontsize=9.0, fontweight='bold')

    # Smartphone (BHW Field Visits)
    draw_phone(24, 27)
    ax.text(24, 22.0, "Smartphone (GPS)\n(BHW Field Visits)",
            ha='center', va='center', fontfamily=font_family, fontsize=9.0, fontweight='bold')

    # Client Tier sub-caption
    ax.text(17, 12.0, "Web Browsers\n(Google Chrome / Edge)\nResponsive UI (Bootstrap 5)",
            ha='center', va='center', fontfamily=font_family, fontsize=8.5, fontstyle='italic',
            bbox=dict(boxstyle="round,pad=0.3", facecolor="#E8F4F8", edgecolor="#BEE3F8", lw=0.8))

    # 2. NETWORK & APPLICATION TIER
    # Cloud (Top of center)
    draw_cloud(51, 48)

    # Router / Wi-Fi Access Point (Middle)
    draw_router(51, 37.5)
    ax.text(51, 33.5, "Wi-Fi Router / ISP Gateway\n(Local LAN & Internet Access)",
            ha='center', va='center', fontfamily=font_family, fontsize=9.0, fontweight='bold')

    # Server Rack (Bottom of center)
    draw_server_rack(51, 20)
    ax.text(51, 12.5, "Apache Web Server & PHP 8.x\nNative PHP (SPA) Engine\n• Auth & Role-based Access\n• Haversine GPS Distance Check\n• Monthly Health Report Generator",
            ha='center', va='center', fontfamily=font_family, fontsize=8.5, fontweight='bold',
            bbox=dict(boxstyle="round,pad=0.4", facecolor="#E8F8F5", edgecolor="#A3E4D7", lw=0.8))

    # 3. DATA TIER (Right)
    draw_database(84, 38)
    ax.text(84, 31.0, "MySQL Relational Database\n(Port 3306)",
            ha='center', va='center', fontfamily=font_family, fontsize=10.5, fontweight='bold')

    ax.text(84, 18.0, "Database Tables:\n• users & bhw_assignments\n  (Zones 1 to 7 Sitios)\n• households & residents\n• visit_schedules & visit_logs\n• barangay_settings (Center GPS)\n• iso_evaluations (ISO 25010)",
            ha='center', va='center', fontfamily=font_family, fontsize=8.5,
            bbox=dict(boxstyle="round,pad=0.5", facecolor="#F3E5F5", edgecolor="#CE93D8", lw=0.8))

    # =========================================================================
    # CONNECTING DATA FLOW LINES & LABELS
    # =========================================================================
    # Lines from Client Tier to Router
    ax.annotate('', xy=(47, 38), xytext=(22, 44),
                arrowprops=dict(arrowstyle="<->", color="#2980B9", lw=1.8))
    ax.annotate('', xy=(47, 37), xytext=(15, 27),
                arrowprops=dict(arrowstyle="<->", color="#2980B9", lw=1.8))
    ax.annotate('', xy=(47, 36), xytext=(28, 27),
                arrowprops=dict(arrowstyle="<->", color="#2980B9", lw=1.8))

    ax.text(32, 43, "Wi-Fi / LAN\nHTTP/HTTPS", ha='center', va='center',
            fontfamily=font_family, fontsize=8.0, fontweight='bold', color="#2980B9")

    # Line from Phone to Cloud (GPS)
    ax.annotate('', xy=(47, 48), xytext=(26, 30),
                arrowprops=dict(arrowstyle="->", color="#E67E22", lw=1.5, linestyle=":"))
    ax.text(33, 33, "GPS Geo-tag", ha='center', va='center',
            fontfamily=font_family, fontsize=7.8, fontweight='bold', color="#D35400")

    # Line from Router to Web Server
    ax.annotate('', xy=(51, 26), xytext=(51, 35.5),
                arrowprops=dict(arrowstyle="<->", color="#16A085", lw=2.0))
    ax.text(56, 30.5, "HTTP / HTTPS\nRequest / Response", ha='left', va='center',
            fontfamily=font_family, fontsize=8.0, fontweight='bold', color="#16A085")

    # Line from Web Server to Database
    ax.annotate('', xy=(77, 38), xytext=(56, 22),
                arrowprops=dict(arrowstyle="<->", color="#8E44AD", lw=2.2))
    ax.text(68.5, 27, "SQL Queries\nPDO Prepared Stmts\n(Port 3306)", ha='center', va='center',
            fontfamily=font_family, fontsize=8.2, fontweight='bold', color="#8E44AD")

    plt.tight_layout()
    plt.savefig(output_png, dpi=300, bbox_inches='tight')
    if output_svg:
        plt.savefig(output_svg, bbox_inches='tight')
    plt.close()
    print(f"Generated realistic vector Architecture diagram: {output_png}")

if __name__ == "__main__":
    draw_system_architecture("Documentation/figures/figure7_architecture.png", "Documentation/figures/figure7_architecture.svg")

