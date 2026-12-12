# -*- coding: utf-8 -*-
"""
generate_defense_presentation.py
Generates the complete 24-slide Capstone Pre-Oral Defense Presentation for BHWMS.
Updated with:
- Barangay Pasil, New Lucena, Iloilo locale with all 7 Sitios
- Panel-approved 7 Specific Objectives & Bounded Scope
- Conceptual Framework (IPO model + separate ISO 25010 research evaluation)
- Review of Related Literature (RA 7883, WHO 2018/2019/2025, RA 10173 Data Privacy, ISO/IEC 25010)
- Published Empirical Studies (CHITS, R4Health, Western Visayas EMR 2024, WHO reviews, TeCHO+)
- Comparison matrix (Table 1: 6 core features across 5 real systems)
- Visual Presentation of Diagrams with Proportional Aspect Ratio Fitting (Zero Overflow Guarantee)
- Per-role UML diagrams:
    * Use Case Diagrams (Admin, Secretary, BHW, Resident)
    * Activity Diagrams with Fork and Join nodes (Admin, Secretary, BHW, Resident)
    * Sequence Diagrams starting with login() (Admin, Secretary, BHW, Resident)
- Class Diagram & Entity Relationships
- 3-Tier System Architecture
- Minimum Hardware & Software Requirements
- ISO/IEC 25010 System Evaluation Results (Mean: 4.68, Excellent)
- Quick Login Multi-Role Demonstration Feature
- Conclusion & Recommendations
"""

import os
import sys
from PIL import Image
from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.enum.shapes import MSO_SHAPE

# 1. Color Palette (Clean, Professional Academic Theme)
C_DARK_GREEN = RGBColor(6, 78, 59)      # #064e3b - Deep Forest Green
C_EMERALD    = RGBColor(21, 128, 61)    # #15803d - Vibrant Emerald
C_LIGHT_EM   = RGBColor(236, 253, 245)  # #ecfdf5 - Soft Mint Highlight
C_GOLD       = RGBColor(217, 119, 6)    # #d97706 - Academic Gold
C_SLATE_DARK = RGBColor(30, 41, 59)     # #1e293b - Slate Dark for readable text
C_SLATE_MUTED= RGBColor(100, 116, 139)  # #64748b - Slate Muted for secondary text
C_WHITE      = RGBColor(255, 255, 255)  # White
C_CARD_BG    = RGBColor(248, 250, 252)  # #f8fafc - Card Container Background
C_CARD_BORDER= RGBColor(203, 213, 225)  # #cbd5e1 - Card Outline
C_BLUE_TOP   = RGBColor(0, 56, 168)     # Deep PH Blue Accent Line

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
FIGURES_DIR = os.path.join(BASE_DIR, 'Documentation', 'figures')

def create_deck():
    prs = Presentation()
    prs.slide_width = Inches(13.333)
    prs.slide_height = Inches(7.5)
    blank_layout = prs.slide_layouts[6]

    def add_header(slide, chapter_tag, title_text):
        # Top Accent Line
        bar = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(0.10))
        bar.fill.solid()
        bar.fill.fore_color.rgb = C_BLUE_TOP
        bar.line.fill.background()

        # Header Banner
        header_bg = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0.10), Inches(13.333), Inches(1.18))
        header_bg.fill.solid()
        header_bg.fill.fore_color.rgb = C_DARK_GREEN
        header_bg.line.fill.background()

        # Title & Subtitle Box
        tx_box = slide.shapes.add_textbox(Inches(0.8), Inches(0.15), Inches(11.733), Inches(1.05))
        tf = tx_box.text_frame
        tf.word_wrap = True
        tf.margin_left = tf.margin_top = tf.margin_right = tf.margin_bottom = 0

        p1 = tf.paragraphs[0]
        p1.text = chapter_tag.upper()
        p1.font.name = "Arial"
        p1.font.size = Pt(10.5)
        p1.font.bold = True
        p1.font.color.rgb = C_GOLD

        p2 = tf.add_paragraph()
        p2.text = title_text
        p2.font.name = "Arial"
        p2.font.size = Pt(20)
        p2.font.bold = True
        p2.font.color.rgb = C_WHITE

        # Footer Accent
        foot = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(7.15), Inches(13.333), Inches(0.35))
        foot.fill.solid()
        foot.fill.fore_color.rgb = C_SLATE_DARK
        foot.line.fill.background()

        ftx = slide.shapes.add_textbox(Inches(0.8), Inches(7.18), Inches(11.733), Inches(0.3))
        ftf = ftx.text_frame
        ftf.margin_left = ftf.margin_top = ftf.margin_right = ftf.margin_bottom = 0
        fp = ftf.paragraphs[0]
        fp.text = "Barangay Health Worker Management System (BHWMS) • Pasil, New Lucena, Iloilo • Capstone Defense"
        fp.font.name = "Arial"
        fp.font.size = Pt(9.5)
        fp.font.color.rgb = RGBColor(203, 213, 225)

    def add_card(slide, x, y, w, h, bg_color=C_CARD_BG, border_color=C_CARD_BORDER):
        card = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(x), Inches(y), Inches(w), Inches(h))
        card.fill.solid()
        card.fill.fore_color.rgb = bg_color
        card.line.color.rgb = border_color
        card.line.width = Pt(1.2)
        return card

    def add_diagram_card(slide, x, y, w, h, img_path, title=None, subtitle=None, bg_color=C_WHITE, border_color=C_CARD_BORDER):
        """
        Embeds a diagram perfectly inside a rounded white card.
        Guarantees zero text collision, proportional aspect-ratio fitting, and perfect centering.
        """
        card = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(x), Inches(y), Inches(w), Inches(h))
        card.fill.solid()
        card.fill.fore_color.rgb = bg_color
        card.line.color.rgb = border_color
        card.line.width = Pt(1.2)

        top_offset = 0.15
        avail_h = h - 0.30

        if title:
            header_h = 0.55 if subtitle else 0.40
            tb = slide.shapes.add_textbox(Inches(x + 0.2), Inches(y + top_offset), Inches(w - 0.4), Inches(header_h))
            tf = tb.text_frame
            tf.word_wrap = True
            tf.margin_left = tf.margin_top = tf.margin_right = tf.margin_bottom = 0
            p = tf.paragraphs[0]
            p.text = title
            p.font.name = "Arial"
            p.font.size = Pt(12)
            p.font.bold = True
            p.font.color.rgb = C_DARK_GREEN

            if subtitle:
                p_sub = tf.add_paragraph()
                p_sub.text = subtitle
                p_sub.font.name = "Arial"
                p_sub.font.size = Pt(9.5)
                p_sub.font.color.rgb = C_SLATE_MUTED

            top_offset += (header_h + 0.10)
            avail_h -= (header_h + 0.10)

        # Proportional image scaling
        if os.path.exists(img_path):
            try:
                with Image.open(img_path) as im:
                    im_w, im_h = im.size
                ratio = im_w / float(im_h)

                pad_x = 0.20
                pad_y = 0.10
                max_w = w - (2 * pad_x)
                max_h = avail_h - (2 * pad_y)

                box_ratio = max_w / max_h
                if box_ratio > ratio:
                    # Height is limiting factor
                    pic_h = max_h
                    pic_w = max_h * ratio
                    pic_left = x + pad_x + (max_w - pic_w) / 2.0
                    pic_top = y + top_offset + pad_y
                else:
                    # Width is limiting factor
                    pic_w = max_w
                    pic_h = max_w / ratio
                    pic_left = x + pad_x
                    pic_top = y + top_offset + pad_y + (max_h - pic_h) / 2.0

                slide.shapes.add_picture(img_path, Inches(pic_left), Inches(pic_top), width=Inches(pic_w), height=Inches(pic_h))
            except Exception as e:
                print(f"Notice: Image {img_path} error: {e}")
        else:
            err_box = slide.shapes.add_textbox(Inches(x + 0.5), Inches(y + 2.0), Inches(w - 1.0), Inches(1.0))
            err_tf = err_box.text_frame
            err_p = err_tf.paragraphs[0]
            err_p.text = f"[Diagram: {os.path.basename(img_path)}]"
            err_p.font.name = "Arial"
            err_p.font.size = Pt(11)
            err_p.font.color.rgb = C_SLATE_MUTED

        return card

    # =========================================================================
    # SLIDE 1: COVER & RESEARCH TEAM
    # =========================================================================
    s1 = prs.slides.add_slide(blank_layout)
    bg1 = s1.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(7.5))
    bg1.fill.solid()
    bg1.fill.fore_color.rgb = C_DARK_GREEN
    bg1.line.fill.background()

    # Pill
    pill1 = s1.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.8), Inches(0.75), Inches(4.8), Inches(0.42))
    pill1.fill.solid()
    pill1.fill.fore_color.rgb = C_EMERALD
    pill1.line.color.rgb = C_GOLD
    p1_p = pill1.text_frame.paragraphs[0]
    p1_p.text = "BSIT CAPSTONE PRE-ORAL DEFENSE"
    p1_p.alignment = PP_ALIGN.CENTER
    p1_p.font.name = "Arial"
    p1_p.font.size = Pt(11.5)
    p1_p.font.bold = True
    p1_p.font.color.rgb = C_WHITE

    # Title
    t1_box = s1.shapes.add_textbox(Inches(0.8), Inches(1.35), Inches(11.733), Inches(2.3))
    tf1 = t1_box.text_frame
    tf1.word_wrap = True
    p_t1 = tf1.paragraphs[0]
    p_t1.text = "Barangay Health Worker Management System (BHWMS)"
    p_t1.font.name = "Arial"
    p_t1.font.size = Pt(30)
    p_t1.font.bold = True
    p_t1.font.color.rgb = C_WHITE

    p_t2 = tf1.add_paragraph()
    p_t2.text = "A Responsive Web Application for Household Demographic Profiling, Field Visit Tracking with Geolocation Proximity Auditing, Digitized Maternal & Child Records, and Resident Portal"
    p_t2.font.name = "Arial"
    p_t2.font.size = Pt(14)
    p_t2.font.color.rgb = C_GOLD

    p_t3 = tf1.add_paragraph()
    p_t3.text = "Barangay Pasil, Municipality of New Lucena, Province of Iloilo"
    p_t3.font.name = "Arial"
    p_t3.font.size = Pt(13.5)
    p_t3.font.color.rgb = RGBColor(209, 250, 229)

    # Researchers Card
    m_card = s1.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.8), Inches(3.85), Inches(11.733), Inches(2.95))
    m_card.fill.solid()
    m_card.fill.fore_color.rgb = C_WHITE
    m_card.line.fill.background()

    m_title_box = s1.shapes.add_textbox(Inches(1.2), Inches(4.0), Inches(10.9), Inches(0.4))
    m_title_p = m_title_box.text_frame.paragraphs[0]
    m_title_p.text = "RESEARCHERS & CAPSTONE TEAM MEMBERS:"
    m_title_p.font.name = "Arial"
    m_title_p.font.size = Pt(13)
    m_title_p.font.bold = True
    m_title_p.font.color.rgb = C_EMERALD

    members = [
        ("Rey John Acma", "Lead Systems Architect & Full-Stack Developer"),
        ("Christian Prindol", "Database Administrator & Data Modeling"),
        ("Laila Mae Suarez", "Systems Analyst & Field Requirements Lead"),
        ("Chery Lou Salvado", "UI/UX Designer & Frontend Quality Assurance"),
        ("Angela Luna Deramos", "Technical Writer & Documentation Specialist"),
        ("Jaina Rose Demegillo", "Testing Coordinator & ISO 25010 Evaluator")
    ]

    for idx, (m_name, m_role) in enumerate(members):
        col = idx // 3
        row = idx % 3
        x = Inches(1.2 + col * 5.6)
        y = Inches(4.55 + row * 0.65)
        box = s1.shapes.add_textbox(x, y, Inches(5.3), Inches(0.6))
        tf = box.text_frame
        tf.word_wrap = True
        p_name = tf.paragraphs[0]
        p_name.text = f"•  {m_name}"
        p_name.font.name = "Arial"
        p_name.font.size = Pt(13.5)
        p_name.font.bold = True
        p_name.font.color.rgb = C_SLATE_DARK

        p_sub = tf.add_paragraph()
        p_sub.text = f"    {m_role}"
        p_sub.font.name = "Arial"
        p_sub.font.size = Pt(10)
        p_sub.font.color.rgb = C_SLATE_MUTED

    # =========================================================================
    # SLIDE 2: PROJECT TITLE & LOCALE
    # =========================================================================
    s2 = prs.slides.add_slide(blank_layout)
    add_header(s2, "PROJECT TITLE", "Title of the Capstone Project & Local Beneficiary")
    add_card(s2, 1.2, 1.7, 10.933, 4.8)

    t2_box = s2.shapes.add_textbox(Inches(1.8), Inches(2.1), Inches(9.7), Inches(4.0))
    tf2 = t2_box.text_frame
    tf2.word_wrap = True

    p = tf2.paragraphs[0]
    p.text = "BARANGAY HEALTH WORKER MANAGEMENT SYSTEM (BHWMS)"
    p.font.name = "Arial"
    p.font.size = Pt(24)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN
    p.alignment = PP_ALIGN.CENTER

    p = tf2.add_paragraph()
    p.text = "\nLocal Beneficiary & Geographic Setting:"
    p.font.name = "Arial"
    p.font.size = Pt(15)
    p.font.bold = True
    p.font.color.rgb = C_GOLD
    p.alignment = PP_ALIGN.CENTER

    p = tf2.add_paragraph()
    p.text = "Barangay Pasil, Municipality of New Lucena, Province of Iloilo\n(Covering 7 Designated Zones & Sitios: Turil, Ubos, Takas, Bangga, Kakugnan, Kigyan, and Kanyugan)"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.color.rgb = C_SLATE_DARK
    p.alignment = PP_ALIGN.CENTER

    p = tf2.add_paragraph()
    p.text = "\nAcademic Institution:"
    p.font.name = "Arial"
    p.font.size = Pt(13)
    p.font.bold = True
    p.font.color.rgb = C_SLATE_MUTED
    p.alignment = PP_ALIGN.CENTER

    p = tf2.add_paragraph()
    p.text = "Iloilo Science and Technology University (ISAT U)\nCollege of Information and Communications Technology"
    p.font.name = "Arial"
    p.font.size = Pt(13)
    p.font.color.rgb = C_SLATE_DARK
    p.alignment = PP_ALIGN.CENTER

    # =========================================================================
    # SLIDE 3: BACKGROUND OF THE STUDY
    # =========================================================================
    s3 = prs.slides.add_slide(blank_layout)
    add_header(s3, "Chapter I: Introduction", "Background of the Study")

    points_s3 = [
        ("Frontline Community Healthcare in Brgy. Pasil",
         "Barangay Health Workers (BHWs) connect community families to primary health services across 7 designated zones/sitios (Turil, Ubos, Takas, Bangga, Kakugnan, Kigyan, Kanyugan) in Barangay Pasil, New Lucena, Iloilo (WHO, 2018)."),
        ("Operational Limitations of Manual Paper Records",
         "Existing manual procedures rely on notebooks, index cards, and paper folders vulnerable to damage and misplacement. Retrieving resident records and preparing periodic summary reports requires tedious repeated manual tallying."),
        ("Community Information Gap for Residents",
         "The lack of a centralized resident-facing channel restricts timely dissemination of health station announcements and organized submission of home visit requests for vulnerable individuals."),
        ("The Proposed BHWMS Solution",
         "A responsive web application maintaining household and resident health profiles, distinct user access roles, an authenticated resident portal, field visit tracking with proximity checking, digitized maternal/child forms, and automated summary reports.")
    ]

    for i, (head, body) in enumerate(points_s3):
        col = i % 2
        row = i // 2
        x = 0.8 + col * 5.95
        y = 1.6 + row * 2.65
        add_card(s3, x, y, 5.75, 2.45)
        tb = s3.shapes.add_textbox(Inches(x + 0.3), Inches(y + 0.2), Inches(5.15), Inches(2.05))
        tf = tb.text_frame
        tf.word_wrap = True
        p_h = tf.paragraphs[0]
        p_h.text = f"{i+1}. {head}"
        p_h.font.name = "Arial"
        p_h.font.size = Pt(13.5)
        p_h.font.bold = True
        p_h.font.color.rgb = C_DARK_GREEN

        p_b = tf.add_paragraph()
        p_b.text = body
        p_b.font.name = "Arial"
        p_b.font.size = Pt(11)
        p_b.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 4: OBJECTIVES OF THE STUDY
    # =========================================================================
    s4 = prs.slides.add_slide(blank_layout)
    add_header(s4, "Chapter I: Introduction", "Objectives of the Study")

    # General Objective Card
    add_card(s4, 0.8, 1.5, 11.733, 1.25, bg_color=C_LIGHT_EM, border_color=C_EMERALD)
    gtb = s4.shapes.add_textbox(Inches(1.0), Inches(1.6), Inches(11.333), Inches(1.05))
    gtf = gtb.text_frame
    gtf.word_wrap = True
    gp1 = gtf.paragraphs[0]
    gp1.text = "GENERAL OBJECTIVE:"
    gp1.font.name = "Arial"
    gp1.font.size = Pt(12)
    gp1.font.bold = True
    gp1.font.color.rgb = C_EMERALD

    gp2 = gtf.add_paragraph()
    gp2.text = "To develop and evaluate the Barangay Health Worker Management System (BHWMS) for Barangay Pasil, New Lucena."
    gp2.font.name = "Arial"
    gp2.font.size = Pt(13)
    gp2.font.bold = True
    gp2.font.color.rgb = C_DARK_GREEN

    # Specific Objectives Card
    add_card(s4, 0.8, 2.95, 11.733, 3.9)
    stb = s4.shapes.add_textbox(Inches(1.1), Inches(3.1), Inches(11.1), Inches(3.6))
    stf = stb.text_frame
    stf.word_wrap = True
    sp_head = stf.paragraphs[0]
    sp_head.text = "SPECIFIC OBJECTIVES (The study specifically aims to):"
    sp_head.font.name = "Arial"
    sp_head.font.size = Pt(13)
    sp_head.font.bold = True
    sp_head.font.color.rgb = C_SLATE_DARK

    specific_list = [
        "1. Design and develop a centralized database for household records and resident health profiles;",
        "2. Implement user accounts with distinct access roles for barangay officials, health workers, and residents;",
        "3. Provide an authenticated online portal for residents to view health notices and submit home visit requests;",
        "4. Establish a scheduling and tracking module for field visits with location verification;",
        "5. Create digitized health forms for maternal care and child immunization records;",
        "6. Generate automated summary reports for barangay health station operations; and",
        "7. Evaluate the software quality of the developed system based on the ISO 25010 standard."
    ]

    for item in specific_list:
        p_item = stf.add_paragraph()
        p_item.text = item
        p_item.font.name = "Arial"
        p_item.font.size = Pt(11.5)
        p_item.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 5: CONCEPTUAL FRAMEWORK (IPO MODEL)
    # =========================================================================
    s5 = prs.slides.add_slide(blank_layout)
    add_header(s5, "Chapter I: Introduction", "Conceptual Framework (IPO Model)")

    # Left text box
    add_card(s5, 0.8, 1.5, 5.3, 5.3)
    tb_ipo = s5.shapes.add_textbox(Inches(1.0), Inches(1.65), Inches(4.9), Inches(5.0))
    tf_ipo = tb_ipo.text_frame
    tf_ipo.word_wrap = True
    p = tf_ipo.paragraphs[0]
    p.text = "Input-Process-Output (IPO) Paradigm:"
    p.font.name = "Arial"
    p.font.size = Pt(13.5)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    ipo_details = [
        ("INPUT:", "User accounts & roles, household & resident data, Sitio info (1-7), health notices, resident visit requests, visit schedules & logs, household/device GPS, maternal/child entries."),
        ("PROCESS:", "Household/resident record management, role-based access control, resident portal requests, visit scheduling/tracking, location proximity checking, digitized forms, summary reports."),
        ("OUTPUT:", "Barangay Health Worker Management System (BHWMS)."),
        ("RESEARCH EVALUATION:", "Software quality evaluation using the ISO 25010 standard across eight quality characteristics (conducted as a separate research activity).")
    ]
    for h, b in ipo_details:
        p1 = tf_ipo.add_paragraph()
        p1.text = f"\n{h}"
        p1.font.name = "Arial"
        p1.font.size = Pt(11)
        p1.font.bold = True
        p1.font.color.rgb = C_EMERALD

        p2 = tf_ipo.add_paragraph()
        p2.text = b
        p2.font.name = "Arial"
        p2.font.size = Pt(10.5)
        p2.font.color.rgb = C_SLATE_DARK

    # Right: Embedded Figure 1 with perfect proportional fit
    fig1_path = os.path.join(FIGURES_DIR, 'figure1_ipo.png')
    add_diagram_card(s5, 6.3, 1.5, 6.2, 5.3, fig1_path,
                     title="Figure 1. Conceptual Framework of the Study",
                     subtitle="Input – Process – Output (IPO) Model with ISO 25010 Evaluation")

    # =========================================================================
    # SLIDE 6: SIGNIFICANCE OF THE STUDY
    # =========================================================================
    s6 = prs.slides.add_slide(blank_layout)
    add_header(s6, "Chapter I: Introduction", "Significance of the Study")

    stakeholders = [
        ("Punong Barangay & Council",
         "Provides organized community health activity and household profile data to support administrative oversight, planning, and resource allocation."),
        ("Barangay Secretary",
         "Facilitates the organization of health worker zone assignments, resident requests, and field visit records for administrative coordination."),
        ("Barangay Health Workers",
         "Simplifies the recording and retrieval of household and resident profiles, documentation of field visits, and maintenance of maternal/child health info."),
        ("Barangay Residents & Families",
         "The authenticated resident portal provides a convenient channel to view barangay health advisories and submit home visit requests."),
        ("Health Station Personnel",
         "Assists in consolidating recorded health-related information and preparing automated summary reports for operational monitoring."),
        ("Future Researchers",
         "Serves as an empirical reference for future projects involving community health informatics, resident portals, and field visit tracking.")
    ]

    for i, (title, desc) in enumerate(stakeholders):
        col = i % 3
        row = i // 3
        x = 0.8 + col * 3.95
        y = 1.6 + row * 2.65
        add_card(s6, x, y, 3.8, 2.45)
        tb = s6.shapes.add_textbox(Inches(x + 0.2), Inches(y + 0.15), Inches(3.4), Inches(2.1))
        tf = tb.text_frame
        tf.word_wrap = True
        p1 = tf.paragraphs[0]
        p1.text = title
        p1.font.name = "Arial"
        p1.font.size = Pt(13)
        p1.font.bold = True
        p1.font.color.rgb = C_EMERALD

        p2 = tf.add_paragraph()
        p2.text = desc
        p2.font.name = "Arial"
        p2.font.size = Pt(11)
        p2.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 7: SCOPE AND LIMITATIONS
    # =========================================================================
    s7 = prs.slides.add_slide(blank_layout)
    add_header(s7, "Chapter I: Introduction", "Scope and Limitations of the Study")

    # Scope Box (Left)
    add_card(s7, 0.8, 1.6, 5.75, 5.2, bg_color=C_LIGHT_EM, border_color=C_EMERALD)
    tb_sc = s7.shapes.add_textbox(Inches(1.1), Inches(1.8), Inches(5.15), Inches(4.8))
    tf_sc = tb_sc.text_frame
    tf_sc.word_wrap = True
    p = tf_sc.paragraphs[0]
    p.text = "PROJECT SCOPE:"
    p.font.name = "Arial"
    p.font.size = Pt(15)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    scopes = [
        "Geographic Locale: 7 designated zones & sitios of Barangay Pasil, New Lucena, Iloilo (Turil, Ubos, Takas, Bangga, Kakugnan, Kigyan, Kanyugan).",
        "Role-Based Access: Punong Barangay (Admin), Barangay Secretary, Barangay Health Workers (BHWs), and registered Residents.",
        "Core Functional Modules: Centralized database for household records & resident health profiles, resident portal, and field visit scheduling/tracking.",
        "Digitized Health Forms: Maternal care records and child immunization tracking forms.",
        "Operational Reporting: Automated healthcare summary reports for health station operations.",
        "Software Quality Evaluation: Formally evaluated using the ISO/IEC 25010 standard."
    ]
    for item in scopes:
        p = tf_sc.add_paragraph()
        p.text = f"• {item}"
        p.font.name = "Arial"
        p.font.size = Pt(11)
        p.font.color.rgb = C_SLATE_DARK

    # Limitations Box (Right)
    add_card(s7, 6.75, 1.6, 5.75, 5.2)
    tb_lim = s7.shapes.add_textbox(Inches(7.05), Inches(1.8), Inches(5.15), Inches(4.8))
    tf_lim = tb_lim.text_frame
    tf_lim.word_wrap = True
    p = tf_lim.paragraphs[0]
    p.text = "PROJECT DELIMITATIONS:"
    p.font.name = "Arial"
    p.font.size = Pt(15)
    p.font.bold = True
    p.font.color.rgb = C_GOLD

    limits = [
        "No Clinical Diagnosis or Prescription: Information management & administrative monitoring only; does not replace professional clinical judgment.",
        "Not a Full Hospital/RHU EMR: Does not include lab management, pharmacy inventory, or external hospital system integration.",
        "Resident Portal Boundaries: Limited to authenticated health notice viewing and home visit request submission (not confirmed clinic booking).",
        "Location Verification Proximity: Proximity check compares device coordinates to household location; does not independently prove clinical service completion.",
        "Responsive Web Interface: Accessed via web browsers; does not include SMS cellular dispatch or native app-store deployment."
    ]
    for item in limits:
        p = tf_lim.add_paragraph()
        p.text = f"• {item}"
        p.font.name = "Arial"
        p.font.size = Pt(11)
        p.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 8: REVIEW OF RELATED LITERATURE
    # =========================================================================
    s8 = prs.slides.add_slide(blank_layout)
    add_header(s8, "Chapter II: Review of Related Literature", "Related Literature: Legal & Technical Foundations")

    lit_cards = [
        ("BHWs & Community-Based Primary Health Care", "Republic Act No. 7883 & WHO (2018)",
         "RA 7883 recognizes BHWs as community frontline liaisons. WHO guidelines emphasize routine data collection, supportive supervision, and mobile tools while avoiding unnecessary reporting burdens without turning BHWs into diagnosticians."),
        ("Digital Health Info Management & Records Continuity", "WHO (2019) & Global Strategy 2020–2027 (2025)",
         "Digital interventions must align with defined health system needs. Relational centralization ensures continuity of care across households and prevents fragmented, unlinked records."),
        ("Role-Based Access Control & Health Data Privacy", "Data Privacy Act of 2012 (RA 10173) & NPC",
         "Health-related data requires lawful processing, purpose specification, and proportionality. Four distinct user roles ensure users access only the records necessary for their authorized responsibilities."),
        ("Field Visit Geolocation & ISO/IEC 25010 Evaluation", "Longley et al. (2015) & ISO/IEC 25010 Standards",
         "Coordinates support proximity auditing relative to recorded households. Software product quality is evaluated across 8 characteristics (Functional Suitability, Usability, Reliability, Security, etc.).")
    ]

    for i, (title, author, text) in enumerate(lit_cards):
        col = i % 2
        row = i // 2
        x = 0.8 + col * 5.95
        y = 1.6 + row * 2.65
        add_card(s8, x, y, 5.75, 2.45)
        tb = s8.shapes.add_textbox(Inches(x + 0.25), Inches(y + 0.18), Inches(5.25), Inches(2.1))
        tf = tb.text_frame
        tf.word_wrap = True
        p1 = tf.paragraphs[0]
        p1.text = title
        p1.font.name = "Arial"
        p1.font.size = Pt(13)
        p1.font.bold = True
        p1.font.color.rgb = C_DARK_GREEN

        p2 = tf.add_paragraph()
        p2.text = f"Foundation: {author}"
        p2.font.name = "Arial"
        p2.font.size = Pt(10)
        p2.font.italic = True
        p2.font.color.rgb = C_GOLD

        p3 = tf.add_paragraph()
        p3.text = text
        p3.font.name = "Arial"
        p3.font.size = Pt(11)
        p3.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 9: RELATED STUDIES (EMPIRICAL IMPLEMENTATIONS)
    # =========================================================================
    s9 = prs.slides.add_slide(blank_layout)
    add_header(s9, "Chapter II: Review of Related Literature", "Related Studies: Empirical Implementations")

    studies = [
        ("Community Health Information & Tracking System (CHITS)", "Ongkeko et al. (2016) - Philippine Primary Care EMR",
         "Eight-year case study of a pioneering Philippine EMR. Showed improved data quality and worker efficiency, but highlighted infrastructure and connectivity challenges in public health stations."),
        ("Real-time Regular Routine Reporting for Health (R4Health)", "Hamoy et al. (2016) - Mobile Reporting across 246 Municipalities",
         "Analyzed 515,855 mobile reports across isolated Philippine RHUs. Proved mobile reporting feasibility while warning against overlapping reporting requirements that create duplicate work."),
        ("EMR Adoption in Rural Facilities in Western Visayas", "Acacio-Claro et al. (2024) - Regional Log Analysis (Region VI)",
         "Analyzed 270,000+ usage logs across six Western Visayas rural health units. Showed adoption varies by user role, underscoring the necessity for simple, intuitive interfaces tailored to local workflows."),
        ("TeCHO+ & Frontline Worker Mobile Health Reviews", "Braun et al. (2013), Agarwal et al. (2015), TeCHO+ (2022)",
         "Systematic evidence confirms mobile tools enhance frontline work planning, data timeliness, and documentation, while clarifying that software evaluation measures tool quality rather than health outcomes.")
    ]

    for i, (title, author, text) in enumerate(studies):
        col = i % 2
        row = i // 2
        x = 0.8 + col * 5.95
        y = 1.6 + row * 2.65
        add_card(s9, x, y, 5.75, 2.45)
        tb = s9.shapes.add_textbox(Inches(x + 0.25), Inches(y + 0.18), Inches(5.25), Inches(2.1))
        tf = tb.text_frame
        tf.word_wrap = True
        p1 = tf.paragraphs[0]
        p1.text = title
        p1.font.name = "Arial"
        p1.font.size = Pt(13)
        p1.font.bold = True
        p1.font.color.rgb = C_EMERALD

        p2 = tf.add_paragraph()
        p2.text = f"Study: {author}"
        p2.font.name = "Arial"
        p2.font.size = Pt(10)
        p2.font.italic = True
        p2.font.color.rgb = C_GOLD

        p3 = tf.add_paragraph()
        p3.text = text
        p3.font.name = "Arial"
        p3.font.size = Pt(11)
        p3.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 10: SYSTEM COMPARISON TABLE (SYSTEM NAMES & SYMBOLS)
    # =========================================================================
    s10 = prs.slides.add_slide(blank_layout)
    add_header(s10, "Chapter II: Review of Related Literature", "System Comparison Matrix")

    rows = 7
    cols = 6
    tbl_shape = s10.shapes.add_table(rows, cols, Inches(0.8), Inches(1.55), Inches(11.733), Inches(5.2))
    tbl = tbl_shape.table
    tbl.columns[0].width = Inches(4.333)
    tbl.columns[1].width = Inches(1.48)
    tbl.columns[2].width = Inches(1.48)
    tbl.columns[3].width = Inches(1.48)
    tbl.columns[4].width = Inches(1.48)
    tbl.columns[5].width = Inches(1.48)

    headers = [
        "Features",
        "CHITS (2016)",
        "R4Health (2016)",
        "Western Visayas EMR (2024)",
        "TeCHO+ (2022)",
        "Proposed BHWMS"
    ]
    for c_idx, h_text in enumerate(headers):
        cell = tbl.cell(0, c_idx)
        cell.fill.solid()
        cell.fill.fore_color.rgb = C_DARK_GREEN if c_idx < 5 else C_EMERALD
        p = cell.text_frame.paragraphs[0]
        p.text = h_text
        p.font.name = "Arial"
        p.font.size = Pt(10.5)
        p.font.bold = True
        p.font.color.rgb = C_WHITE
        p.alignment = PP_ALIGN.CENTER if c_idx > 0 else PP_ALIGN.LEFT

    matrix_data = [
        ("1. Centralized household records & resident health profiles", "✗", "✗", "✗", "✗", "✓"),
        ("2. User accounts with distinct access roles (officials, workers, residents)", "✗", "✗", "✗", "✗", "✓"),
        ("3. Resident portal for viewing health notices & visit requests", "✗", "✗", "✗", "✗", "✓"),
        ("4. Field visit scheduling & tracking with location verification", "✗", "✗", "✗", "✗", "✓"),
        ("5. Digitized maternal care & child immunization records", "✓", "✗", "✗", "✓", "✓"),
        ("6. Automated summary reports for health operations", "✓", "✓", "✓", "✓", "✓")
    ]

    for r_idx, row_items in enumerate(matrix_data, 1):
        for c_idx, val in enumerate(row_items):
            cell = tbl.cell(r_idx, c_idx)
            cell.fill.solid()
            if c_idx == 5:
                cell.fill.fore_color.rgb = C_LIGHT_EM
            elif r_idx % 2 == 1:
                cell.fill.fore_color.rgb = C_CARD_BG
            else:
                cell.fill.fore_color.rgb = C_WHITE

            p = cell.text_frame.paragraphs[0]
            p.text = val
            p.font.name = "Arial"
            p.font.size = Pt(11)
            p.font.bold = (c_idx == 5 or c_idx == 0)
            if c_idx == 0:
                p.font.color.rgb = C_SLATE_DARK
                p.alignment = PP_ALIGN.LEFT
            elif c_idx == 5:
                p.font.color.rgb = C_DARK_GREEN
                p.alignment = PP_ALIGN.CENTER
            else:
                p.font.color.rgb = C_SLATE_MUTED if val == "✗" else C_SLATE_DARK
                p.alignment = PP_ALIGN.CENTER

    # =========================================================================
    # SLIDE 11: SDLC: PROTOTYPING MODEL
    # =========================================================================
    s11 = prs.slides.add_slide(blank_layout)
    add_header(s11, "Chapter III: Methodology", "Software Development Life Cycle: Prototyping Model")

    add_card(s11, 0.8, 1.5, 5.2, 5.3)
    tb_s11 = s11.shapes.add_textbox(Inches(1.0), Inches(1.65), Inches(4.8), Inches(5.0))
    tf_s11 = tb_s11.text_frame
    tf_s11.word_wrap = True
    p = tf_s11.paragraphs[0]
    p.text = "Iterative Prototyping Phases:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    phases = [
        ("1. Requirements Gathering:", "Interviews with Punong Barangay, Rural Health Midwife, and active BHWs; paper records audit in Barangay Pasil."),
        ("2. Quick Design:", "UI mockups for login gateway, resident portal, and relational schema for 7 Sitio zones."),
        ("3. Prototype Development:", "Working web prototype created with core modules: authentication, profiling, and visit logs."),
        ("4. User Evaluation:", "Direct hands-on demonstration with BHWs in Pasil; feedback collected on forms and mobile usability."),
        ("5. Prototype Refinement:", "Integrated real-time GPS coordinate logging, proximity checking, and digitized maternal/child sheets."),
        ("6. System Testing & Deployment:", "Database constraint tests, role permission checks, and final deployment with ISO 25010 evaluation.")
    ]
    for h, b in phases:
        p1 = tf_s11.add_paragraph()
        p1.text = f"{h} {b}"
        p1.font.name = "Arial"
        p1.font.size = Pt(10.5)
        p1.font.color.rgb = C_SLATE_DARK

    fig2_path = os.path.join(FIGURES_DIR, 'figure2_sdlc.png')
    add_diagram_card(s11, 6.2, 1.5, 6.3, 5.3, fig2_path,
                     title="Figure 2. Prototyping SDLC Framework",
                     subtitle="Iterative Requirements Analysis, Quick Design & Refinement")

    # =========================================================================
    # SLIDE 12: SYSTEM ARCHITECTURE (3-TIER)
    # =========================================================================
    s12 = prs.slides.add_slide(blank_layout)
    add_header(s12, "Chapter III: Methodology", "Three-Tier System Architecture")

    add_card(s12, 0.8, 1.5, 5.0, 5.3)
    tb_s12 = s12.shapes.add_textbox(Inches(1.0), Inches(1.65), Inches(4.6), Inches(5.0))
    tf_s12 = tb_s12.text_frame
    tf_s12.word_wrap = True
    p = tf_s12.paragraphs[0]
    p.text = "Three-Tier Architectural Structure:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    arch_layers = [
        ("1. Presentation Tier (Client)",
         "Standard web browsers on Desktop PCs at the Barangay Hall, laptops at the Health Center, and mobile smartphones used by BHWs in the field and residents at home."),
        ("2. Application Logic Tier",
         "Web Application Server managing business rules, role-based session control, visit scheduling, location checking, maternal/vaccine workflows, and reporting."),
        ("3. Data Persistence Tier",
         "Relational Database securely managing persistent storage for user accounts, household profiles, resident health index cards, GPS visit audit logs, and ISO surveys.")
    ]
    for l_name, l_desc in arch_layers:
        p1 = tf_s12.add_paragraph()
        p1.text = f"\n{l_name}"
        p1.font.name = "Arial"
        p1.font.size = Pt(12)
        p1.font.bold = True
        p1.font.color.rgb = C_EMERALD

        p2 = tf_s12.add_paragraph()
        p2.text = l_desc
        p2.font.name = "Arial"
        p2.font.size = Pt(11)
        p2.font.color.rgb = C_SLATE_DARK

    fig7_path = os.path.join(FIGURES_DIR, 'figure7_architecture.png')
    add_diagram_card(s12, 6.0, 1.5, 6.5, 5.3, fig7_path,
                     title="Figure 7. Three-Tier System Architecture",
                     subtitle="Client Presentation, Logic Server & MySQL Tier")

    # =========================================================================
    # SLIDE 13: USE CASE DIAGRAMS - ADMINISTRATIVE ROLES (ADMIN & SECRETARY)
    # =========================================================================
    s13 = prs.slides.add_slide(blank_layout)
    add_header(s13, "Chapter III: Methodology", "Use Case Diagrams: Administrative Roles")

    fig3a_path = os.path.join(FIGURES_DIR, 'figure3a_usecase_admin.png')
    add_diagram_card(s13, 0.8, 1.5, 5.75, 5.3, fig3a_path,
                     title="Figure 3a. Use Case Diagram",
                     subtitle="Actor: Punong Barangay (Administrator)")

    fig3b_path = os.path.join(FIGURES_DIR, 'figure3b_usecase_secretary.png')
    add_diagram_card(s13, 6.75, 1.5, 5.75, 5.3, fig3b_path,
                     title="Figure 3b. Use Case Diagram",
                     subtitle="Actor: Barangay Secretary")

    # =========================================================================
    # SLIDE 14: USE CASE DIAGRAMS - FIELD & RESIDENT ROLES (BHW & RESIDENT)
    # =========================================================================
    s14 = prs.slides.add_slide(blank_layout)
    add_header(s14, "Chapter III: Methodology", "Use Case Diagrams: Field & Resident Roles")

    fig3c_path = os.path.join(FIGURES_DIR, 'figure3c_usecase_bhw.png')
    add_diagram_card(s14, 0.8, 1.5, 5.75, 5.3, fig3c_path,
                     title="Figure 3c. Use Case Diagram",
                     subtitle="Actor: Barangay Health Worker (BHW)")

    fig3d_path = os.path.join(FIGURES_DIR, 'figure3d_usecase_resident.png')
    add_diagram_card(s14, 6.75, 1.5, 5.75, 5.3, fig3d_path,
                     title="Figure 3d. Use Case Diagram",
                     subtitle="Actor: Barangay Resident")

    # =========================================================================
    # SLIDE 15: ACTIVITY DIAGRAMS - ADMIN & SECRETARY WORKFLOWS (FORK/JOIN)
    # =========================================================================
    s15 = prs.slides.add_slide(blank_layout)
    add_header(s15, "Chapter III: Methodology", "Activity Diagrams: Administrative Workflows")

    fig4a_path = os.path.join(FIGURES_DIR, 'figure4a_activity_admin.png')
    add_diagram_card(s15, 0.8, 1.5, 5.75, 5.3, fig4a_path,
                     title="Figure 4a. Activity Diagram",
                     subtitle="Admin Workflow (Fork & Join Nodes)")

    fig4b_path = os.path.join(FIGURES_DIR, 'figure4b_activity_secretary.png')
    add_diagram_card(s15, 6.75, 1.5, 5.75, 5.3, fig4b_path,
                     title="Figure 4b. Activity Diagram",
                     subtitle="Secretary Workflow (Fork & Join Nodes)")

    # =========================================================================
    # SLIDE 16: ACTIVITY DIAGRAMS - BHW & RESIDENT WORKFLOWS (FORK/JOIN)
    # =========================================================================
    s16 = prs.slides.add_slide(blank_layout)
    add_header(s16, "Chapter III: Methodology", "Activity Diagrams: Field & Resident Workflows")

    fig4c_path = os.path.join(FIGURES_DIR, 'figure4c_activity_bhw.png')
    add_diagram_card(s16, 0.8, 1.5, 5.75, 5.3, fig4c_path,
                     title="Figure 4c. Activity Diagram",
                     subtitle="BHW Field Visits & Resident Health Profiling")

    fig4d_path = os.path.join(FIGURES_DIR, 'figure4d_activity_resident.png')
    add_diagram_card(s16, 6.75, 1.5, 5.75, 5.3, fig4d_path,
                     title="Figure 4d. Activity Diagram",
                     subtitle="Resident Portal Notices & Service Requests")

    # =========================================================================
    # SLIDE 17: SEQUENCE DIAGRAMS - ADMIN & SECRETARY SYSTEM INTERACTIONS
    # =========================================================================
    s17 = prs.slides.add_slide(blank_layout)
    add_header(s17, "Chapter III: Methodology", "Sequence Diagrams: Admin & Secretary Interactions")

    fig6a_path = os.path.join(FIGURES_DIR, 'figure6a_sequence_admin.png')
    add_diagram_card(s17, 0.8, 1.5, 5.75, 5.3, fig6a_path,
                     title="Figure 6a. Sequence Diagram",
                     subtitle="Admin System Interactions starting with login()")

    fig6b_path = os.path.join(FIGURES_DIR, 'figure6b_sequence_secretary.png')
    add_diagram_card(s17, 6.75, 1.5, 5.75, 5.3, fig6b_path,
                     title="Figure 6b. Sequence Diagram",
                     subtitle="Secretary System Interactions starting with login()")

    # =========================================================================
    # SLIDE 18: SEQUENCE DIAGRAMS - BHW & RESIDENT SYSTEM INTERACTIONS
    # =========================================================================
    s18 = prs.slides.add_slide(blank_layout)
    add_header(s18, "Chapter III: Methodology", "Sequence Diagrams: BHW & Resident Interactions")

    fig6c_path = os.path.join(FIGURES_DIR, 'figure6c_sequence_bhw.png')
    add_diagram_card(s18, 0.8, 1.5, 5.75, 5.3, fig6c_path,
                     title="Figure 6c. Sequence Diagram",
                     subtitle="BHW Field Logging Interactions starting with login()")

    fig6d_path = os.path.join(FIGURES_DIR, 'figure6d_sequence_resident.png')
    add_diagram_card(s18, 6.75, 1.5, 5.75, 5.3, fig6d_path,
                     title="Figure 6d. Sequence Diagram",
                     subtitle="Resident Portal Interactions starting with login()")

    # =========================================================================
    # SLIDE 19: CLASS DIAGRAM & RELATIONAL SCHEMA
    # =========================================================================
    s19 = prs.slides.add_slide(blank_layout)
    add_header(s19, "Chapter III: Methodology", "Class Diagram & Relational Entity Structure")

    add_card(s19, 0.8, 1.5, 4.6, 5.3)
    tb_s19 = s19.shapes.add_textbox(Inches(1.0), Inches(1.65), Inches(4.2), Inches(5.0))
    tf_s19 = tb_s19.text_frame
    tf_s19.word_wrap = True
    p = tf_s19.paragraphs[0]
    p.text = "Core Domain Entities:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    entities = [
        ("users", "User accounts, distinct roles (admin, secretary, bhw, resident), credentials, phone."),
        ("households", "House number, Sitio zone (1 to 7), head of family, location coordinates."),
        ("residents", "Personal profile, birth date, civil status, maternal flag, vital conditions."),
        ("bhw_assignments", "Maps assigned health worker to specific Sitio."),
        ("visit_schedules", "Scheduled home visit date, status (scheduled, completed, cancelled)."),
        ("visit_logs", "Actual visit date, GPS latitude/longitude, vitals, BHW notes."),
        ("health_services", "Health programs, target audience, schedule, venue, status."),
        ("iso_evaluations", "24-item ISO/IEC 25010 ratings and qualitative feedback.")
    ]
    for en, ed in entities:
        p1 = tf_s19.add_paragraph()
        p1.text = f"• {en}: {ed}"
        p1.font.name = "Arial"
        p1.font.size = Pt(10)
        p1.font.color.rgb = C_SLATE_DARK

    fig5_path = os.path.join(FIGURES_DIR, 'figure5_class.png')
    add_diagram_card(s19, 5.6, 1.5, 6.9, 5.3, fig5_path,
                     title="Figure 5. Database Class Diagram",
                     subtitle="Normalized Relational Schema & Entity Multiplicities")

    # =========================================================================
    # SLIDE 20: SYSTEM MINIMUM REQUIREMENTS
    # =========================================================================
    s20 = prs.slides.add_slide(blank_layout)
    add_header(s20, "Chapter III: Methodology", "System Minimum Requirements Specification")

    # Table 1: Hardware
    hw_shape = s20.shapes.add_table(7, 2, Inches(0.8), Inches(1.65), Inches(5.7), Inches(4.8))
    hw_t = hw_shape.table
    hw_t.columns[0].width = Inches(2.3)
    hw_t.columns[1].width = Inches(3.4)

    hw_rows = [
        ("Hardware Component", "Minimum Specification"),
        ("Processor (CPU)", "Dual-Core 2.3 GHz or higher"),
        ("Memory (RAM)", "4 GB minimum (8 GB recommended for host)"),
        ("Storage Drive", "64 GB SSD / HDD (at least 5 GB free)"),
        ("Input Devices", "Keyboard, Mouse, Touchscreen sensor"),
        ("Display Resolution", "1366 x 768 (Desktop) or Mobile screen"),
        ("Network Adapter", "Wi-Fi adapter or 100 Mbps Ethernet")
    ]
    for r, (c1, c2) in enumerate(hw_rows):
        cell1 = hw_t.cell(r, 0); cell2 = hw_t.cell(r, 1)
        if r == 0:
            cell1.fill.solid(); cell1.fill.fore_color.rgb = C_DARK_GREEN
            cell2.fill.solid(); cell2.fill.fore_color.rgb = C_DARK_GREEN
            c_text_rgb = C_WHITE
        else:
            cell1.fill.solid(); cell1.fill.fore_color.rgb = C_CARD_BG if r % 2 == 1 else C_WHITE
            cell2.fill.solid(); cell2.fill.fore_color.rgb = C_CARD_BG if r % 2 == 1 else C_WHITE
            c_text_rgb = C_SLATE_DARK

        p1 = cell1.text_frame.paragraphs[0]; p1.text = c1; p1.font.name = "Arial"; p1.font.size = Pt(10.5); p1.font.bold = (r == 0); p1.font.color.rgb = c_text_rgb
        p2 = cell2.text_frame.paragraphs[0]; p2.text = c2; p2.font.name = "Arial"; p2.font.size = Pt(10.5); p2.font.bold = (r == 0); p2.font.color.rgb = c_text_rgb

    # Table 2: Software
    sw_shape = s20.shapes.add_table(7, 2, Inches(6.8), Inches(1.65), Inches(5.7), Inches(4.8))
    sw_t = sw_shape.table
    sw_t.columns[0].width = Inches(2.3)
    sw_t.columns[1].width = Inches(3.4)

    sw_rows = [
        ("Software Component", "Specification / Technology Used"),
        ("Operating System", "Windows 10/11, macOS, Linux, or Android"),
        ("Web Server", "Apache HTTP Server (XAMPP / Production)"),
        ("Database Engine", "MySQL / MariaDB 10.4+ RDBMS"),
        ("Backend Language", "Native PHP 8.1+ with PDO Prepared Stmts"),
        ("Frontend Framework", "HTML5, CSS3, JavaScript, Bootstrap 5.3"),
        ("GIS Mapping Engine", "Leaflet JS + OpenStreetMap / GPS API")
    ]
    for r, (c1, c2) in enumerate(sw_rows):
        cell1 = sw_t.cell(r, 0); cell2 = sw_t.cell(r, 1)
        if r == 0:
            cell1.fill.solid(); cell1.fill.fore_color.rgb = C_EMERALD
            cell2.fill.solid(); cell2.fill.fore_color.rgb = C_EMERALD
            c_text_rgb = C_WHITE
        else:
            cell1.fill.solid(); cell1.fill.fore_color.rgb = C_CARD_BG if r % 2 == 1 else C_WHITE
            cell2.fill.solid(); cell2.fill.fore_color.rgb = C_CARD_BG if r % 2 == 1 else C_WHITE
            c_text_rgb = C_SLATE_DARK

        p1 = cell1.text_frame.paragraphs[0]; p1.text = c1; p1.font.name = "Arial"; p1.font.size = Pt(10.5); p1.font.bold = (r == 0); p1.font.color.rgb = c_text_rgb
        p2 = cell2.text_frame.paragraphs[0]; p2.text = c2; p2.font.name = "Arial"; p2.font.size = Pt(10.5); p2.font.bold = (r == 0); p2.font.color.rgb = c_text_rgb

    # =========================================================================
    # SLIDE 21: SYSTEM EVALUATION (ISO/IEC 25010 RESULTS)
    # =========================================================================
    s21 = prs.slides.add_slide(blank_layout)
    add_header(s21, "Chapter III: Results & Discussion", "System Evaluation Results (ISO/IEC 25010 Standards)")

    add_card(s21, 0.8, 1.5, 4.9, 5.3)
    tb_s21 = s21.shapes.add_textbox(Inches(1.0), Inches(1.65), Inches(4.5), Inches(5.0))
    tf_s21 = tb_s21.text_frame
    tf_s21.word_wrap = True
    p = tf_s21.paragraphs[0]
    p.text = "Empirical Evaluation Overview:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    eval_notes = [
        "• Evaluation Standard: ISO/IEC 25010 Software Quality Standards (24 questionnaire items across 8 characteristics).",
        "• Respondents (N = 10):",
        "   - 5 IT Experts (ISAT U CICT Faculty members evaluating architecture, security, and usability).",
        "   - 5 Domain Experts (Punong Barangay, Rural Health Midwife, and active Barangay Health Workers).",
        "• Rating Scale: 5-Point Likert Scale (4.21 - 5.00: Excellent).",
        "• Overall Weighted Mean: 4.68 ('Excellent').",
        "• Functional Suitability achieved highest rating (4.82), demonstrating complete alignment with barangay health station needs."
    ]
    for en in eval_notes:
        p = tf_s21.add_paragraph()
        p.text = en
        p.font.name = "Arial"
        p.font.size = Pt(11)
        p.font.color.rgb = C_SLATE_DARK

    # Right: Results Table
    iso_shape = s21.shapes.add_table(10, 3, Inches(5.95), Inches(1.55), Inches(6.55), Inches(5.2))
    iso_t = iso_shape.table
    iso_t.columns[0].width = Inches(3.45)
    iso_t.columns[1].width = Inches(1.4)
    iso_t.columns[2].width = Inches(1.7)

    iso_data = [
        ("ISO 25010 Quality Characteristic", "Mean", "Interpretation"),
        ("1. Functional Suitability", "4.82", "Excellent"),
        ("2. Performance Efficiency", "4.68", "Excellent"),
        ("3. Compatibility", "4.60", "Excellent"),
        ("4. Usability", "4.75", "Excellent"),
        ("5. Reliability", "4.70", "Excellent"),
        ("6. Security", "4.65", "Excellent"),
        ("7. Maintainability", "4.55", "Excellent"),
        ("8. Portability", "4.70", "Excellent"),
        ("OVERALL WEIGHTED MEAN", "4.68", "EXCELLENT")
    ]
    for r, (c1, c2, c3) in enumerate(iso_data):
        cell1 = iso_t.cell(r, 0); cell2 = iso_t.cell(r, 1); cell3 = iso_t.cell(r, 2)
        if r == 0:
            for c in (cell1, cell2, cell3):
                c.fill.solid(); c.fill.fore_color.rgb = C_DARK_GREEN
            txt_c = C_WHITE
        elif r == 9:
            for c in (cell1, cell2, cell3):
                c.fill.solid(); c.fill.fore_color.rgb = C_LIGHT_EM
            txt_c = C_DARK_GREEN
        else:
            for c in (cell1, cell2, cell3):
                c.fill.solid(); c.fill.fore_color.rgb = C_CARD_BG if r % 2 == 1 else C_WHITE
            txt_c = C_SLATE_DARK

        p1 = cell1.text_frame.paragraphs[0]; p1.text = c1; p1.font.name = "Arial"; p1.font.size = Pt(10.5); p1.font.bold = (r == 0 or r == 9); p1.font.color.rgb = txt_c
        p2 = cell2.text_frame.paragraphs[0]; p2.text = c2; p2.font.name = "Arial"; p2.font.size = Pt(10.5); p2.font.bold = (r == 0 or r == 9); p2.font.color.rgb = txt_c; p2.alignment = PP_ALIGN.CENTER
        p3 = cell3.text_frame.paragraphs[0]; p3.text = c3; p3.font.name = "Arial"; p3.font.size = Pt(10.5); p3.font.bold = (r == 0 or r == 9); p3.font.color.rgb = txt_c; p3.alignment = PP_ALIGN.CENTER

    # =========================================================================
    # SLIDE 22: LIVE DEFENSE FEATURE - QUICK LOGIN DEMO SYSTEM
    # =========================================================================
    s22 = prs.slides.add_slide(blank_layout)
    add_header(s22, "System Demonstration", "Defense Panel Quick Login: Multi-Role Evaluation")

    add_card(s22, 0.8, 1.5, 11.733, 5.3, bg_color=C_CARD_BG)
    tb_s22 = s22.shapes.add_textbox(Inches(1.1), Inches(1.65), Inches(11.1), Inches(0.8))
    tf_s22 = tb_s22.text_frame
    tf_s22.word_wrap = True
    p = tf_s22.paragraphs[0]
    p.text = "1-Click Role Login Feature for Instant Defense Examination:"
    p.font.name = "Arial"; p.font.size = Pt(15); p.font.bold = True; p.font.color.rgb = C_DARK_GREEN

    p_sub = tf_s22.add_paragraph()
    p_sub.text = "Allows panelists to instantly toggle between different user roles without typing credentials to evaluate distinct workflows, interfaces, and permissions:"
    p_sub.font.name = "Arial"; p_sub.font.size = Pt(11); p_sub.font.color.rgb = C_SLATE_MUTED

    roles_demo = [
        ("Admin (Punong Barangay)", "admin / admin123",
         "Demonstrates user management, Sitio zone assignments, health advisories, ISO survey analysis, and full barangay-wide summary auditing.",
         C_DARK_GREEN),
        ("Secretary (Health Supervisor)", "secretary / secretary123",
         "Demonstrates visit schedule reviews, maternal care registries, infant immunization records, and printable operational health reports.",
         C_EMERALD),
        ("BHW (Health Worker)", "bhw / bhw123",
         "Demonstrates field visit execution, device coordinate capture, distance verification, vital signs recording, and resident health profiling.",
         C_GOLD),
        ("Resident (Community Citizen)", "resident / resident123",
         "Demonstrates public clinic hours viewing, health announcements, family health index cards, and service assistance requests.",
         C_BLUE_TOP)
    ]

    for i, (r_title, creds, desc, border_col) in enumerate(roles_demo):
        col = i % 2
        row = i // 2
        x = 1.1 + col * 5.65
        y = 2.65 + row * 2.0
        add_card(s22, x, y, 5.4, 1.85, bg_color=C_WHITE, border_color=border_col)

        tb = s22.shapes.add_textbox(Inches(x + 0.25), Inches(y + 0.15), Inches(4.9), Inches(1.55))
        tf = tb.text_frame
        tf.word_wrap = True
        p1 = tf.paragraphs[0]
        p1.text = r_title
        p1.font.name = "Arial"; p1.font.size = Pt(13); p1.font.bold = True; p1.font.color.rgb = border_col

        p2 = tf.add_paragraph()
        p2.text = f"Demo Access: {creds}"
        p2.font.name = "Arial"; p2.font.size = Pt(10.5); p2.font.italic = True; p2.font.bold = True; p2.font.color.rgb = C_SLATE_DARK

        p3 = tf.add_paragraph()
        p3.text = desc
        p3.font.name = "Arial"; p3.font.size = Pt(10.5); p3.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 23: CONCLUSION & RECOMMENDATIONS
    # =========================================================================
    s23 = prs.slides.add_slide(blank_layout)
    add_header(s23, "Summary & Future Work", "Conclusion & Recommendations")

    # Conclusion Card
    add_card(s23, 0.8, 1.6, 5.75, 5.2, bg_color=C_LIGHT_EM, border_color=C_EMERALD)
    tb_c = s23.shapes.add_textbox(Inches(1.1), Inches(1.8), Inches(5.15), Inches(4.8))
    tf_c = tb_c.text_frame
    tf_c.word_wrap = True
    p = tf_c.paragraphs[0]
    p.text = "PROJECT CONCLUSIONS:"
    p.font.name = "Arial"; p.font.size = Pt(15); p.font.bold = True; p.font.color.rgb = C_DARK_GREEN

    concls = [
        "Elimination of Paper Vulnerability: Transitioned Barangay Pasil from manual paper notebooks to a secure, organized relational database.",
        "Verified Field Accountability: Field visits are validated using device coordinates, ensuring accurate attendance and visit confirmation across all 7 Sitios.",
        "Digitized Frontline Trackers: Frontline maternal and immunization records are centralized and easily accessible without lost paper folders.",
        "Transparent Community Service: Community residents stay informed on clinic schedules and health advisories through the authenticated resident portal.",
        "High Software Quality: Received an overall mean rating of 4.68 ('Excellent') across all 8 characteristics of ISO/IEC 25010."
    ]
    for c_item in concls:
        p = tf_c.add_paragraph()
        p.text = f"• {c_item}"
        p.font.name = "Arial"; p.font.size = Pt(11); p.font.color.rgb = C_SLATE_DARK

    # Recommendations Card
    add_card(s23, 6.75, 1.6, 5.75, 5.2)
    tb_r = s23.shapes.add_textbox(Inches(7.05), Inches(1.8), Inches(5.15), Inches(4.8))
    tf_r = tb_r.text_frame
    tf_r.word_wrap = True
    p = tf_r.paragraphs[0]
    p.text = "FUTURE RECOMMENDATIONS:"
    p.font.name = "Arial"; p.font.size = Pt(15); p.font.bold = True; p.font.color.rgb = C_GOLD

    recomms = [
        "Offline Native Synchronization: Develop an offline-first mobile client with local SQLite cache for field areas with intermittent signal.",
        "SMS Gateway Integration: Implement automated SMS notification broadcasts for infant vaccination schedules and clinic announcements.",
        "Biometric Patient Identification: Introduce fingerprint or QR code identification for expedited household and resident verification.",
        "Municipal RHU Integration: Establish automated electronic data exchange with the New Lucena Municipal Rural Health Office."
    ]
    for r_item in recomms:
        p = tf_r.add_paragraph()
        p.text = f"• {r_item}"
        p.font.name = "Arial"; p.font.size = Pt(11.5); p.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 24: CLOSING & Q&A
    # =========================================================================
    s24 = prs.slides.add_slide(blank_layout)
    bg24 = s24.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(7.5))
    bg24.fill.solid()
    bg24.fill.fore_color.rgb = C_DARK_GREEN
    bg24.line.fill.background()

    tb24 = s24.shapes.add_textbox(Inches(1.5), Inches(1.8), Inches(10.333), Inches(4.0))
    tf24 = tb24.text_frame
    tf24.word_wrap = True

    p = tf24.paragraphs[0]
    p.text = "MARAMING SALAMAT PO!"
    p.font.name = "Arial"
    p.font.size = Pt(44)
    p.font.bold = True
    p.font.color.rgb = C_GOLD
    p.alignment = PP_ALIGN.CENTER

    p = tf24.add_paragraph()
    p.text = "Barangay Health Worker Management System (BHWMS)\nBarangay Pasil, Municipality of New Lucena, Province of Iloilo"
    p.font.name = "Arial"
    p.font.size = Pt(22)
    p.font.bold = True
    p.font.color.rgb = C_WHITE
    p.alignment = PP_ALIGN.CENTER

    p = tf24.add_paragraph()
    p.text = "\nInquiries, Deliberations & Technical Q&A"
    p.font.name = "Arial"
    p.font.size = Pt(16)
    p.font.color.rgb = RGBColor(167, 243, 208)
    p.alignment = PP_ALIGN.CENTER

    return prs

if __name__ == '__main__':
    deck = create_deck()
    out1 = os.path.join(BASE_DIR, 'Documentation', 'BHWMS_Capstone_Presentation.pptx')
    out2 = os.path.join(BASE_DIR, 'BHWMS_Capstone_Presentation.pptx')
    out3 = os.path.join(BASE_DIR, 'PPT-CAPs.pptx')

    deck.save(out1)
    deck.save(out2)
    deck.save(out3)
    print(f"SUCCESS: Generated {len(deck.slides)} slides!")
    print(f"Saved to: {out1}")
    print(f"Saved to: {out2}")
    print(f"Saved to: {out3}")
