"""
generate_capstone_ppt.py
Generates the complete 20-slide Capstone Defense Presentation for BHWMS
Matches the structure of PPT-CAPs.pptx and BHWMS Capstone Manuscript Chapters 1-3.
"""
import os
import sys
from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.enum.shapes import MSO_SHAPE

# 1. Colors
C_DARK_GREEN = RGBColor(6, 78, 59)      # #064e3b
C_EMERALD    = RGBColor(21, 128, 61)    # #15803d
C_LIGHT_EM   = RGBColor(236, 253, 245)  # #ecfdf5
C_GOLD       = RGBColor(217, 119, 6)    # #d97706
C_SLATE_DARK = RGBColor(30, 41, 59)     # #1e293b
C_SLATE_MUTED= RGBColor(100, 116, 139)  # #64748b
C_WHITE      = RGBColor(255, 255, 255)
C_CARD_BG    = RGBColor(248, 250, 252)  # #f8fafc
C_CARD_BORDER= RGBColor(226, 232, 240)  # #e2e8f0
C_BLUE_TOP   = RGBColor(0, 56, 168)     # PH Topbar Blue

FIGURES_DIR = os.path.join(os.path.dirname(__file__), 'Documentation', 'figures')

def create_deck():
    prs = Presentation()
    prs.slide_width = Inches(13.333)
    prs.slide_height = Inches(7.5)
    blank_layout = prs.slide_layouts[6] # completely blank layout

    def add_header(slide, chapter_tag, title_text):
        # Top PH Flag Accent Bar
        bar = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(0.12))
        bar.fill.solid()
        bar.fill.fore_color.rgb = C_BLUE_TOP
        bar.line.fill.background()

        # Header background banner
        header_bg = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0.12), Inches(13.333), Inches(1.15))
        header_bg.fill.solid()
        header_bg.fill.fore_color.rgb = C_DARK_GREEN
        header_bg.line.fill.background()

        # Chapter Tag & Title Box
        tx_box = slide.shapes.add_textbox(Inches(0.8), Inches(0.18), Inches(11.733), Inches(1.0))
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
        p2.font.size = Pt(21)
        p2.font.bold = True
        p2.font.color.rgb = C_WHITE

        # Footer accent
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

    # =========================================================================
    # SLIDE 1: RESEARCHERS & MEMBERS
    # =========================================================================
    s1 = prs.slides.add_slide(blank_layout)
    bg1 = s1.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(7.5))
    bg1.fill.solid()
    bg1.fill.fore_color.rgb = C_DARK_GREEN
    bg1.line.fill.background()

    # Top Pill
    pill1 = s1.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.8), Inches(0.8), Inches(4.5), Inches(0.4))
    pill1.fill.solid()
    pill1.fill.fore_color.rgb = C_EMERALD
    pill1.line.color.rgb = C_GOLD
    p1_p = pill1.text_frame.paragraphs[0]
    p1_p.text = "BSIT CAPSTONE PROJECT PRESENTATION"
    p1_p.alignment = PP_ALIGN.CENTER
    p1_p.font.name = "Arial"
    p1_p.font.size = Pt(11)
    p1_p.font.bold = True
    p1_p.font.color.rgb = C_WHITE

    # Title
    t1_box = s1.shapes.add_textbox(Inches(0.8), Inches(1.35), Inches(11.733), Inches(2.2))
    tf1 = t1_box.text_frame
    tf1.word_wrap = True
    p_t1 = tf1.paragraphs[0]
    p_t1.text = "Barangay Health Worker Management System (BHWMS)"
    p_t1.font.name = "Arial"
    p_t1.font.size = Pt(30)
    p_t1.font.bold = True
    p_t1.font.color.rgb = C_WHITE

    p_t2 = tf1.add_paragraph()
    p_t2.text = "Featuring Public Community Health Services Portal for Barangay Pasil, New Lucena, Iloilo"
    p_t2.font.name = "Arial"
    p_t2.font.size = Pt(17)
    p_t2.font.color.rgb = RGBColor(167, 243, 208)

    # Members Container Card
    m_card = s1.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.8), Inches(3.8), Inches(11.733), Inches(2.8))
    m_card.fill.solid()
    m_card.fill.fore_color.rgb = C_WHITE
    m_card.line.fill.background()

    m_title_box = s1.shapes.add_textbox(Inches(1.2), Inches(3.95), Inches(10.9), Inches(0.4))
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
        y = Inches(4.5 + row * 0.65)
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
    # SLIDE 2: TITLE OF THE STUDY
    # =========================================================================
    s2 = prs.slides.add_slide(blank_layout)
    add_header(s2, "PROJECT TITLE", "Title of the Capstone Project")

    card2 = s2.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(1.2), Inches(1.7), Inches(10.933), Inches(4.8))
    card2.fill.solid()
    card2.fill.fore_color.rgb = C_CARD_BG
    card2.line.color.rgb = C_CARD_BORDER

    t2_box = s2.shapes.add_textbox(Inches(1.8), Inches(2.2), Inches(9.7), Inches(3.8))
    tf2 = t2_box.text_frame
    tf2.word_wrap = True

    p = tf2.paragraphs[0]
    p.text = "BARANGAY HEALTH WORKER MANAGEMENT SYSTEM (BHWMS) FEATURING PUBLIC COMMUNITY HEALTH SERVICES PORTAL"
    p.font.name = "Arial"
    p.font.size = Pt(24)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN
    p.alignment = PP_ALIGN.CENTER

    p = tf2.add_paragraph()
    p.text = "\nLocal Beneficiary & Setting:"
    p.font.name = "Arial"
    p.font.size = Pt(15)
    p.font.bold = True
    p.font.color.rgb = C_GOLD
    p.alignment = PP_ALIGN.CENTER

    p = tf2.add_paragraph()
    p.text = "Barangay Pasil, Municipality of New Lucena, Province of Iloilo\n(Covering 7 Designated Sitios: Turil, Ubos, Takas, Bangga, Kakugnan, Kigyan, Kanyugan)"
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
        ("Frontline Community Healthcare in Pasil",
         "Barangay Health Workers (BHWs) serve as volunteers on the front line of community health across 7 designated Sitios (Turil, Ubos, Takas, Bangga, Kakugnan, Kigyan, Kanyugan) in Pasil, New Lucena, Iloilo."),
        ("Limitations of the Manual Paper Notebook System",
         "Paper records are easily torn, misplaced, or ruined by rain during field rounds. Retrieving patient history takes up to 15 minutes, scheduled visits lack location proof, and monthly tallying causes manual errors."),
        ("Information Gap for Community Residents",
         "Announcements for infant immunization schedules, maternal prenatal clinics, and health check-ups were previously shared only via word-of-mouth or physical posters, leaving many households uninformed."),
        ("The BHWMS Digital Solution",
         "Provides a centralized relational database, automated BHW zone allocations, house-to-house GPS location verification, digitized maternal/child health forms, and an open public health services portal.")
    ]

    for i, (head, body) in enumerate(points_s3):
        col = i % 2
        row = i // 2
        x = Inches(0.8 + col * 5.95)
        y = Inches(1.6 + row * 2.65)
        c = s3.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, x, y, Inches(5.75), Inches(2.45))
        c.fill.solid()
        c.fill.fore_color.rgb = C_CARD_BG
        c.line.color.rgb = C_CARD_BORDER

        tb = s3.shapes.add_textbox(x + Inches(0.3), y + Inches(0.2), Inches(5.15), Inches(2.05))
        tf = tb.text_frame
        tf.word_wrap = True
        p_h = tf.paragraphs[0]
        p_h.text = f"{i+1}. {head}"
        p_h.font.name = "Arial"
        p_h.font.size = Pt(14)
        p_h.font.bold = True
        p_h.font.color.rgb = C_DARK_GREEN

        p_b = tf.add_paragraph()
        p_b.text = body
        p_b.font.name = "Arial"
        p_b.font.size = Pt(11.5)
        p_b.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 4: OBJECTIVES OF THE STUDY
    # =========================================================================
    s4 = prs.slides.add_slide(blank_layout)
    add_header(s4, "Chapter I: Introduction", "Objectives of the Study")

    # General Objective Card
    gen_card = s4.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.8), Inches(1.5), Inches(11.733), Inches(1.2))
    gen_card.fill.solid()
    gen_card.fill.fore_color.rgb = C_LIGHT_EM
    gen_card.line.color.rgb = C_EMERALD

    gtb = s4.shapes.add_textbox(Inches(1.0), Inches(1.6), Inches(11.333), Inches(1.0))
    gtf = gtb.text_frame
    gtf.word_wrap = True
    gp1 = gtf.paragraphs[0]
    gp1.text = "GENERAL OBJECTIVE:"
    gp1.font.name = "Arial"
    gp1.font.size = Pt(12)
    gp1.font.bold = True
    gp1.font.color.rgb = C_EMERALD

    gp2 = gtf.add_paragraph()
    gp2.text = "To develop and evaluate the Barangay Health Worker Management System (BHWMS) featuring a public community health services portal, enabling health workers to easily organize health records, verify field visits, and keep residents informed."
    gp2.font.name = "Arial"
    gp2.font.size = Pt(12)
    gp2.font.color.rgb = C_DARK_GREEN

    # Specific Objectives
    spec_card = s4.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.8), Inches(2.9), Inches(11.733), Inches(3.9))
    spec_card.fill.solid()
    spec_card.fill.fore_color.rgb = C_CARD_BG
    spec_card.line.color.rgb = C_CARD_BORDER

    stb = s4.shapes.add_textbox(Inches(1.1), Inches(3.05), Inches(11.1), Inches(3.6))
    stf = stb.text_frame
    stf.word_wrap = True
    sp_head = stf.paragraphs[0]
    sp_head.text = "SPECIFIC OBJECTIVES (The study specifically aimed to):"
    sp_head.font.name = "Arial"
    sp_head.font.size = Pt(13)
    sp_head.font.bold = True
    sp_head.font.color.rgb = C_SLATE_DARK

    specific_list = [
        "1. Create a central relational database for household profiles and resident health records.",
        "2. Manage user accounts and zone/sitio assignments for Barangay Health Workers across 7 Sitios.",
        "3. Schedule and track house-to-house visits with GPS geolocation distance verification.",
        "4. Provide a public announcement space and portal where residents can stay updated on healthcare services.",
        "5. Provide digitized health forms for maternal prenatal care and infant child immunization tracking.",
        "6. Generate printable summary reports for health center operations and monthly barangay tallying.",
        "7. Evaluate the software quality of the developed system using the ISO 25010 international standard."
    ]

    for item in specific_list:
        p_item = stf.add_paragraph()
        p_item.text = item
        p_item.font.name = "Arial"
        p_item.font.size = Pt(12)
        p_item.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 5: CONCEPTUAL FRAMEWORK (IPO MODEL)
    # =========================================================================
    s5 = prs.slides.add_slide(blank_layout)
    add_header(s5, "Chapter I: Introduction", "Conceptual Framework (IPO Model)")

    # Left text box
    tb_ipo = s5.shapes.add_textbox(Inches(0.8), Inches(1.5), Inches(5.2), Inches(5.2))
    tf_ipo = tb_ipo.text_frame
    tf_ipo.word_wrap = True
    p = tf_ipo.paragraphs[0]
    p.text = "Input-Process-Output (IPO) Paradigm:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    ipo_details = [
        ("INPUT:", "User credentials, resident details, household profiles, 7 Sitio assignments, visit schedules, GPS coordinates, vital signs, public health advisories."),
        ("PROCESS:", "User authentication, household/resident profiling, BHW zone allocation, house-to-house scheduling, GPS distance calculation, maternal/vaccine tracking, report generation."),
        ("OUTPUT:", "Barangay Health Worker Management System (BHWMS) Featuring Public Community Health Services Portal."),
        ("EVALUATION:", "ISO 25010 Software Quality Standards (Functional Suitability, Usability, Reliability, Performance, Security, Portability).")
    ]
    for h, b in ipo_details:
        p1 = tf_ipo.add_paragraph()
        p1.text = f"\n{h}"
        p1.font.name = "Arial"
        p1.font.size = Pt(12)
        p1.font.bold = True
        p1.font.color.rgb = C_EMERALD

        p2 = tf_ipo.add_paragraph()
        p2.text = b
        p2.font.name = "Arial"
        p2.font.size = Pt(11)
        p2.font.color.rgb = C_SLATE_DARK

    # Right: Image
    fig1_path = os.path.join(FIGURES_DIR, 'figure1_ipo.png')
    if os.path.exists(fig1_path):
        s5.shapes.add_picture(fig1_path, Inches(6.2), Inches(1.6), width=Inches(6.3))

    # =========================================================================
    # SLIDE 6: SIGNIFICANCE OF THE STUDY
    # =========================================================================
    s6 = prs.slides.add_slide(blank_layout)
    add_header(s6, "Chapter I: Introduction", "Significance of the Study")

    stakeholders = [
        ("Punong Barangay & Barangay Council",
         "Gives local officials transparent visibility into community health indicators, supporting data-driven healthcare budgeting, medicine allocation, and health policy planning."),
        ("Health Supervisor & Rural Health Midwife",
         "Enables immediate oversight of field visit logs, immunization coverage rates, and generates automated DOH-ready monthly reports without paper delay."),
        ("Barangay Health Workers (BHWs)",
         "Eliminates bulky logbooks, prevents misplaced files, automates distance validation for home visits, and makes resident health histories instantly searchable."),
        ("Barangay Residents & Families",
         "Ensures accessible public health announcements, transparent clinic schedules, simple resident signup, and reliable BHW home visits across all 7 Sitios."),
        ("ISAT U & IT Department",
         "Demonstrates the real-world application of Information Technology capstones in empowering local government health stations and rural governance."),
        ("Future Researchers",
         "Serves as an empirical baseline and technical reference for future studies developing localized health information systems and GPS-assisted field tracking.")
    ]

    for i, (title, desc) in enumerate(stakeholders):
        col = i % 3
        row = i // 3
        x = Inches(0.8 + col * 3.95)
        y = Inches(1.6 + row * 2.65)
        c = s6.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, x, y, Inches(3.8), Inches(2.45))
        c.fill.solid()
        c.fill.fore_color.rgb = C_CARD_BG
        c.line.color.rgb = C_CARD_BORDER

        tb = s6.shapes.add_textbox(x + Inches(0.2), y + Inches(0.15), Inches(3.4), Inches(2.1))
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
    add_header(s7, "Chapter I: Introduction", "Scope and Limitations")

    # Scope Box (Left)
    c_sc = s7.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.8), Inches(1.6), Inches(5.75), Inches(5.2))
    c_sc.fill.solid()
    c_sc.fill.fore_color.rgb = C_LIGHT_EM
    c_sc.line.color.rgb = C_EMERALD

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
        "Geographic Locale: 7 designated Sitios of Barangay Pasil, New Lucena, Iloilo (Turil, Ubos, Takas, Bangga, Kakugnan, Kigyan, Kanyugan).",
        "Role-Based Access: Punong Barangay (Admin), Health Supervisor (Secretary), Barangay Health Workers (BHWs), and Residents.",
        "Core Functional Modules: Centralized resident registry, household profiling, BHW zone allocation, house-to-house scheduling, and GPS visit logging.",
        "Digitized Health Forms: Maternal prenatal tracking and child immunization record management.",
        "Interactive Geolocation Map: Color-coded pins, Sitio clusters, distance auditing via Haversine calculation.",
        "Public Portal: Free public access for residents to view schedules, programs, and request assistance."
    ]
    for item in scopes:
        p = tf_sc.add_paragraph()
        p.text = f"• {item}"
        p.font.name = "Arial"
        p.font.size = Pt(11.5)
        p.font.color.rgb = C_SLATE_DARK

    # Limitations Box (Right)
    c_lim = s7.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(6.75), Inches(1.6), Inches(5.75), Inches(5.2))
    c_lim.fill.solid()
    c_lim.fill.fore_color.rgb = C_CARD_BG
    c_lim.line.color.rgb = C_CARD_BORDER

    tb_lim = s7.shapes.add_textbox(Inches(7.05), Inches(1.8), Inches(5.15), Inches(4.8))
    tf_lim = tb_lim.text_frame
    tf_lim.word_wrap = True
    p = tf_lim.paragraphs[0]
    p.text = "PROJECT LIMITATIONS:"
    p.font.name = "Arial"
    p.font.size = Pt(15)
    p.font.bold = True
    p.font.color.rgb = C_GOLD

    limits = [
        "Web Application Platform: Runs as a responsive web app via local network / standard hosting (not distributed as an app store APK/IPA).",
        "Staff vs. Public Boundary: Residents can view announcements, request visits, and access their own portal; official health record modification is restricted to staff.",
        "GPS Accuracy: Dependent on the client hardware sensor and network availability of the BHW's device during field rounds.",
        "SMS Integration: Does not send automated SMS telco text messages (relies on real-time web portal updates).",
        "Administrative Scope: Serves as an administrative health records and visit monitoring tool, not a clinical diagnostic system."
    ]
    for item in limits:
        p = tf_lim.add_paragraph()
        p.text = f"• {item}"
        p.font.name = "Arial"
        p.font.size = Pt(11.5)
        p.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 8: REVIEW OF RELATED LITERATURE
    # =========================================================================
    s8 = prs.slides.add_slide(blank_layout)
    add_header(s8, "Chapter II: Review of Related Literature", "Related Literature Concepts")

    lit_cards = [
        ("Community Healthcare & Health Worker Operations", "WHO (2018) & DOH (2019)",
         "Community health workers are the frontline foundation of primary health delivery. Transitioning from paper logs to organized digital tools significantly increases maternal consultations, vaccination coverage, and field efficiency."),
        ("Relational Database Systems in Governance", "Coronel & Morris (2016) / Laudon & Laudon (2020)",
         "Relational DBMS prevents record redundancy, ensures referential integrity between household and resident profiles, and enables rapid multi-user search and automated reporting in public administration."),
        ("Geolocation Verification & Location Intelligence", "Longley et al. (2015) / Qureshi et al. (2019)",
         "Capturing precise GPS coordinates during field visits provides verifiable proof of worker attendance, validates proximity to households, and optimizes community health resource distribution."),
        ("Software Quality Evaluation Standards", "Pressman (2010) / ISO/IEC 25010 (2011)",
         "Standardized software quality assessment across 8 key characteristics (Functional Suitability, Usability, Performance, Security, etc.) provides rigorous empirical validation from IT experts and domain users.")
    ]

    for i, (title, author, text) in enumerate(lit_cards):
        col = i % 2
        row = i // 2
        x = Inches(0.8 + col * 5.95)
        y = Inches(1.6 + row * 2.65)
        c = s8.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, x, y, Inches(5.75), Inches(2.45))
        c.fill.solid()
        c.fill.fore_color.rgb = C_CARD_BG
        c.line.color.rgb = C_CARD_BORDER

        tb = s8.shapes.add_textbox(x + Inches(0.25), y + Inches(0.18), Inches(5.25), Inches(2.1))
        tf = tb.text_frame
        tf.word_wrap = True
        p1 = tf.paragraphs[0]
        p1.text = title
        p1.font.name = "Arial"
        p1.font.size = Pt(13.5)
        p1.font.bold = True
        p1.font.color.rgb = C_DARK_GREEN

        p2 = tf.add_paragraph()
        p2.text = f"Key Source: {author}"
        p2.font.name = "Arial"
        p2.font.size = Pt(10.5)
        p2.font.italic = True
        p2.font.color.rgb = C_GOLD

        p3 = tf.add_paragraph()
        p3.text = text
        p3.font.name = "Arial"
        p3.font.size = Pt(11)
        p3.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 9: RELATED STUDIES
    # =========================================================================
    s9 = prs.slides.add_slide(blank_layout)
    add_header(s9, "Chapter II: Review of Related Literature", "Related Systems & Empirical Studies")

    studies = [
        ("Barangay Health Information System", "Santos & Ramos (2020) - Quezon City",
         "Developed a clinic information system that reduced patient record lookup from 15 minutes to under 10 seconds. However, it was strictly designed for clinic walk-ins and lacked field visit scheduling, BHW zone allocation, or GPS location checking."),
        ("Maternal & Child Health Tracking System", "Dela Cruz & Mendoza (2021) - Pangasinan",
         "Digitized DOH Target Client Lists for maternal prenatal care and infant vaccines, speeding up report generation by 85%. However, it was a standalone single-PC application without zone assignments or interactive map tracking."),
        ("Mobile Field Worker Monitoring System", "Fernandez & Tan (2022) - Cebu",
         "Proved that GPS location capture confirms field attendance and prevents false reporting. However, it was limited to location tracking only and lacked health records, patient vital signs, or community health workflows."),
        ("Rural Health Unit EMR System", "Alcantara (2019) - Iloilo",
         "Investigated electronic medical records in a municipal health office. Prevented misplaced records but contained complex clinical interfaces that volunteer BHWs found difficult, and lacked an ISO 25010 quality evaluation.")
    ]

    for i, (title, author, text) in enumerate(studies):
        col = i % 2
        row = i // 2
        x = Inches(0.8 + col * 5.95)
        y = Inches(1.6 + row * 2.65)
        c = s9.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, x, y, Inches(5.75), Inches(2.45))
        c.fill.solid()
        c.fill.fore_color.rgb = C_CARD_BG
        c.line.color.rgb = C_CARD_BORDER

        tb = s9.shapes.add_textbox(x + Inches(0.25), y + Inches(0.18), Inches(5.25), Inches(2.1))
        tf = tb.text_frame
        tf.word_wrap = True
        p1 = tf.paragraphs[0]
        p1.text = title
        p1.font.name = "Arial"
        p1.font.size = Pt(13.5)
        p1.font.bold = True
        p1.font.color.rgb = C_EMERALD

        p2 = tf.add_paragraph()
        p2.text = f"Study Reference: {author}"
        p2.font.name = "Arial"
        p2.font.size = Pt(10.5)
        p2.font.italic = True
        p2.font.color.rgb = C_GOLD

        p3 = tf.add_paragraph()
        p3.text = text
        p3.font.name = "Arial"
        p3.font.size = Pt(11)
        p3.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 10: SYSTEM COMPARISON TABLE
    # =========================================================================
    s10 = prs.slides.add_slide(blank_layout)
    add_header(s10, "Chapter II: Review of Related Literature", "System Feature Comparison Matrix")

    rows = 10
    cols = 6
    tbl_shape = s10.shapes.add_table(rows, cols, Inches(0.8), Inches(1.6), Inches(11.733), Inches(5.1))
    tbl = tbl_shape.table
    tbl.columns[0].width = Inches(4.333)
    tbl.columns[1].width = Inches(1.48)
    tbl.columns[2].width = Inches(1.48)
    tbl.columns[3].width = Inches(1.48)
    tbl.columns[4].width = Inches(1.48)
    tbl.columns[5].width = Inches(1.48)

    headers = ["System Features", "Santos (2020)", "Dela Cruz (2021)", "Fernandez (2022)", "Alcantara (2019)", "This Study (BHWMS)"]
    for c_idx, h_text in enumerate(headers):
        cell = tbl.cell(0, c_idx)
        cell.fill.solid()
        cell.fill.fore_color.rgb = C_DARK_GREEN if c_idx < 5 else C_EMERALD
        p = cell.text_frame.paragraphs[0]
        p.text = h_text
        p.font.name = "Arial"
        p.font.size = Pt(11)
        p.font.bold = True
        p.font.color.rgb = C_WHITE
        p.alignment = PP_ALIGN.CENTER if c_idx > 0 else PP_ALIGN.LEFT

    matrix_data = [
        ("Centralized Resident & Household Profiling", "✓", "✓", "✗", "✓", "✓"),
        ("BHW Zone & Sitio Assignment Management (7 Sitios)", "✗", "✗", "✗", "✗", "✓"),
        ("House-to-House Visit Scheduling & Tracking", "✗", "✓", "✓", "✗", "✓"),
        ("GPS Geolocation Capture & Map Verification", "✗", "✗", "✓", "✗", "✓"),
        ("Digitized Maternal & Immunization Trackers", "✗", "✓", "✗", "✓", "✓"),
        ("Public Community Health Portal for Residents", "✗", "✗", "✗", "✗", "✓"),
        ("Multi-Role User Access Control (Admin, Staff, Resident)", "✓", "✗", "✗", "✓", "✓"),
        ("Automated Summary & Report Generation", "✓", "✓", "✓", "✓", "✓"),
        ("Formal ISO 25010 Quality Evaluation", "✗", "✗", "✗", "✗", "✓")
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
            else:
                p.font.color.rgb = C_DARK_GREEN if val == "✓" else C_SLATE_MUTED
                p.alignment = PP_ALIGN.CENTER

    # =========================================================================
    # SLIDE 11: METHODOLOGY - PROTOTYPING MODEL
    # =========================================================================
    s11 = prs.slides.add_slide(blank_layout)
    add_header(s11, "Chapter III: Methodology", "Software Development Life Cycle: Prototyping Model")

    tb_s11 = s11.shapes.add_textbox(Inches(0.8), Inches(1.5), Inches(5.2), Inches(5.3))
    tf_s11 = tb_s11.text_frame
    tf_s11.word_wrap = True
    p = tf_s11.paragraphs[0]
    p.text = "Iterative Prototyping Phases:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    phases = [
        ("1. Requirements Gathering:", "Interviews with Punong Barangay, Rural Health Midwife, and active BHWs; review of paper family index cards and logbooks."),
        ("2. Quick Design:", "UI mockups for public health announcement board, resident registry, and ER diagram schema for 7 Sitio zones."),
        ("3. Prototype Development:", "Working native PHP prototype created with core modules: announcements, authentication, and basic visit logs."),
        ("4. User Evaluation:", "Direct hands-on demonstration with BHWs in Pasil; feedback collected on font size and map tracking."),
        ("5. Prototype Refinement:", "Integrated real-time GPS coordinate logging, distance auditing, and digitized maternal/child sheets."),
        ("6. System Testing & Deployment:", "Database constraint tests, role permission checks, and final deployment with ISO 25010 evaluation.")
    ]
    for h, b in phases:
        p1 = tf_s11.add_paragraph()
        p1.text = f"{h} {b}"
        p1.font.name = "Arial"
        p1.font.size = Pt(10.5)
        p1.font.color.rgb = C_SLATE_DARK

    fig2_path = os.path.join(FIGURES_DIR, 'figure2_sdlc.png')
    if os.path.exists(fig2_path):
        s11.shapes.add_picture(fig2_path, Inches(6.2), Inches(1.7), width=Inches(6.3))

    # =========================================================================
    # SLIDE 12: SYSTEM FLOWCHART
    # =========================================================================
    s12 = prs.slides.add_slide(blank_layout)
    add_header(s12, "Chapter III: Methodology", "System Flowchart & Navigation Logic")

    flow_cards = [
        ("Step 1: System Entry & Authentication",
         "Visitors access public URL (/): can view health programs, clinic schedules, 7 Sitios directory, or register/sign in as resident.\nOfficial staff access dedicated personnel portal (/admin) with role authentication."),
        ("Step 2: Role Authorization Gate",
         "The auth controller inspects credentials:\n• Punong Barangay/Admin -> Full Management Console\n• Health Supervisor/Secretary -> Health Records & Reports\n• Barangay Health Worker -> Zone Schedule & Visit Logging\n• Registered Resident -> Personal Health Portal"),
        ("Step 3: Core Health Operations Execution",
         "• Staff manage household profiles & resident health index cards across 7 Sitios.\n• BHWs view assigned schedules, open visit forms, record vitals, and capture device GPS.\n• Automated Haversine function calculates proximity distance to verify household visit."),
        ("Step 4: Reporting, Mapping & Output",
         "• Interactive Leaflet map reflects visited pins, Sitio clusters, and household markers.\n• Generates printable summary reports (maternal care, immunization status, worker logs).\n• Residents view updated health advisories and confirmation of assistance requests.")
    ]

    for i, (title, desc) in enumerate(flow_cards):
        col = i % 2
        row = i // 2
        x = Inches(0.8 + col * 5.95)
        y = Inches(1.6 + row * 2.65)
        c = s12.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, x, y, Inches(5.75), Inches(2.45))
        c.fill.solid()
        c.fill.fore_color.rgb = C_CARD_BG
        c.line.color.rgb = C_CARD_BORDER

        tb = s12.shapes.add_textbox(x + Inches(0.25), y + Inches(0.2), Inches(5.25), Inches(2.05))
        tf = tb.text_frame
        tf.word_wrap = True
        p1 = tf.paragraphs[0]
        p1.text = title
        p1.font.name = "Arial"
        p1.font.size = Pt(13)
        p1.font.bold = True
        p1.font.color.rgb = C_DARK_GREEN

        p2 = tf.add_paragraph()
        p2.text = desc
        p2.font.name = "Arial"
        p2.font.size = Pt(11)
        p2.font.color.rgb = C_SLATE_DARK

    # =========================================================================
    # SLIDE 13: USE CASE DIAGRAM
    # =========================================================================
    s13 = prs.slides.add_slide(blank_layout)
    add_header(s13, "Chapter III: Methodology", "Use Case Diagram (Actors & Capabilities)")

    tb_s13 = s13.shapes.add_textbox(Inches(0.8), Inches(1.5), Inches(4.5), Inches(5.3))
    tf_s13 = tb_s13.text_frame
    tf_s13.word_wrap = True
    p = tf_s13.paragraphs[0]
    p.text = "System Actors & Permissions:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    actor_info = [
        ("Punong Barangay (Admin):", "Manages user accounts, assigns BHWs to 7 Sitios, publishes health advisories, audits reports, inspects map, submits ISO survey."),
        ("Health Supervisor (Secretary):", "Reviews scheduled visits, verifies field logs, monitors maternal and infant vaccine registries, prints health reports."),
        ("Barangay Health Worker (BHW):", "Profiles households & residents, conducts home visits, logs vitals and GPS, updates schedule status to Completed."),
        ("Barangay Resident:", "Views public health services, checks clinic hours, signs up, views family profile, and requests home assistance.")
    ]
    for a, d in actor_info:
        p1 = tf_s13.add_paragraph()
        p1.text = f"\n{a}"
        p1.font.name = "Arial"
        p1.font.size = Pt(11.5)
        p1.font.bold = True
        p1.font.color.rgb = C_EMERALD

        p2 = tf_s13.add_paragraph()
        p2.text = d
        p2.font.name = "Arial"
        p2.font.size = Pt(10.5)
        p2.font.color.rgb = C_SLATE_DARK

    fig3_path = os.path.join(FIGURES_DIR, 'figure3_usecase.png')
    if os.path.exists(fig3_path):
        s13.shapes.add_picture(fig3_path, Inches(5.5), Inches(1.6), width=Inches(7.0))

    # =========================================================================
    # SLIDE 14: ACTIVITY DIAGRAM (FIELD VISIT & GPS)
    # =========================================================================
    s14 = prs.slides.add_slide(blank_layout)
    add_header(s14, "Chapter III: Methodology", "Activity Diagram: Visit Logging & GPS Verification")

    tb_s14 = s14.shapes.add_textbox(Inches(0.8), Inches(1.5), Inches(5.0), Inches(5.3))
    tf_s14 = tb_s14.text_frame
    tf_s14.word_wrap = True
    p = tf_s14.paragraphs[0]
    p.text = "Process Workflow:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    act_steps = [
        "1. BHW signs in with authorized credentials.",
        "2. System displays assigned visits for the current day across the worker's Sitio.",
        "3. Worker physically arrives at the resident's household and opens the visit form.",
        "4. System triggers browser Geolocation API to capture device latitude and longitude.",
        "5. Worker measures and inputs patient vital signs (BP, temperature, pulse), health remarks, and action taken.",
        "6. Form is submitted; the backend verifies that coordinates match within acceptable proximity tolerance.",
        "7. Schedule status updates to 'Completed', and the visit marker reflects instantly on the interactive map."
    ]
    for st in act_steps:
        p = tf_s14.add_paragraph()
        p.text = st
        p.font.name = "Arial"
        p.font.size = Pt(11)
        p.font.color.rgb = C_SLATE_DARK

    fig4_path = os.path.join(FIGURES_DIR, 'figure4_activity.png')
    if os.path.exists(fig4_path):
        s14.shapes.add_picture(fig4_path, Inches(6.0), Inches(1.6), width=Inches(6.5))

    # =========================================================================
    # SLIDE 15: SEQUENCE DIAGRAM (WORKER FIELD VISIT)
    # =========================================================================
    s15 = prs.slides.add_slide(blank_layout)
    add_header(s15, "Chapter III: Methodology", "Sequence Diagram: BHW Field Visit Logging")

    tb_s15 = s15.shapes.add_textbox(Inches(0.8), Inches(1.5), Inches(4.8), Inches(5.3))
    tf_s15 = tb_s15.text_frame
    tf_s15.word_wrap = True
    p = tf_s15.paragraphs[0]
    p.text = "Sequence of Interactions:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    seq_steps = [
        "• BHW Client initiates form request via browser.",
        "• Visit Controller renders patient profile and household baseline data.",
        "• Browser Geolocation API reads device hardware coordinates.",
        "• Controller invokes Location Verification Engine.",
        "• Location Engine executes Haversine mathematical distance calculation against target household coordinates.",
        "• Database Repository stores visit log, vital signs, and GPS audit trail.",
        "• System returns JSON response with SweetAlert confirmation and updates schedule registry."
    ]
    for sq in seq_steps:
        p = tf_s15.add_paragraph()
        p.text = sq
        p.font.name = "Arial"
        p.font.size = Pt(11)
        p.font.color.rgb = C_SLATE_DARK

    fig6_path = os.path.join(FIGURES_DIR, 'figure6_sequence.png')
    if os.path.exists(fig6_path):
        s15.shapes.add_picture(fig6_path, Inches(5.8), Inches(1.6), width=Inches(6.7))

    # =========================================================================
    # SLIDE 16: CLASS DIAGRAM / RELATIONAL SCHEMA
    # =========================================================================
    s16 = prs.slides.add_slide(blank_layout)
    add_header(s16, "Chapter III: Methodology", "Class Diagram & Relational Database Schema")

    tb_s16 = s16.shapes.add_textbox(Inches(0.8), Inches(1.5), Inches(4.5), Inches(5.3))
    tf_s16 = tb_s16.text_frame
    tf_s16.word_wrap = True
    p = tf_s16.paragraphs[0]
    p.text = "Core Relational Entities:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    entities = [
        ("users", "User credentials, role (admin, secretary, bhw, resident), contact info."),
        ("households", "House number, zone/sitio, coordinates, sanitation facilities."),
        ("residents", "Personal info, civil status, maternal flag, hypertension, voter status."),
        ("bhw_assignments", "Maps BHW user ID to specific Sitio (Zones 1 to 7)."),
        ("visit_schedules", "Scheduled home visit dates, status (scheduled, completed, cancelled)."),
        ("visit_logs", "Actual visit date, GPS latitude/longitude, vitals, BHW notes."),
        ("health_services", "Health programs, target audience, schedule, venue, status."),
        ("iso_evaluations", "24-item ISO 25010 survey ratings and qualitative comments.")
    ]
    for en, ed in entities:
        p1 = tf_s16.add_paragraph()
        p1.text = f"• {en}: {ed}"
        p1.font.name = "Arial"
        p1.font.size = Pt(10)
        p1.font.color.rgb = C_SLATE_DARK

    fig5_path = os.path.join(FIGURES_DIR, 'figure5_class.png')
    if os.path.exists(fig5_path):
        s16.shapes.add_picture(fig5_path, Inches(5.5), Inches(1.6), width=Inches(7.0))

    # =========================================================================
    # SLIDE 17: MINIMUM REQUIREMENTS (HARDWARE & SOFTWARE)
    # =========================================================================
    s17 = prs.slides.add_slide(blank_layout)
    add_header(s17, "Chapter III: Methodology", "System Minimum Requirements Specification")

    # Table 1: Hardware
    hw_shape = s17.shapes.add_table(7, 2, Inches(0.8), Inches(1.7), Inches(5.7), Inches(4.8))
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
        cell1 = hw_t.cell(r, 0)
        cell2 = hw_t.cell(r, 1)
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
    sw_shape = s17.shapes.add_table(7, 2, Inches(6.8), Inches(1.7), Inches(5.7), Inches(4.8))
    sw_t = sw_shape.table
    sw_t.columns[0].width = Inches(2.3)
    sw_t.columns[1].width = Inches(3.4)

    sw_rows = [
        ("Software Component", "Specification"),
        ("Operating System", "Windows 10/11, Linux, or macOS"),
        ("Web Server", "Apache HTTP Server (XAMPP / Web Host)"),
        ("Programming Language", "PHP 8.x (Native, Zero Framework Overhead)"),
        ("Database Engine", "MySQL / MariaDB 10.4+"),
        ("Front-End Frameworks", "Bootstrap 5.3, Vanilla CSS, FontAwesome 6"),
        ("Mapping & APIs", "Leaflet JS, OpenStreetMap, Google Maps Engine")
    ]
    for r, (c1, c2) in enumerate(sw_rows):
        cell1 = sw_t.cell(r, 0)
        cell2 = sw_t.cell(r, 1)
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
    # SLIDE 18: SYSTEM ARCHITECTURE
    # =========================================================================
    s18 = prs.slides.add_slide(blank_layout)
    add_header(s18, "Chapter III: Methodology", "3-Tier System Architecture Diagram")

    tb_s18 = s18.shapes.add_textbox(Inches(0.8), Inches(1.5), Inches(4.5), Inches(5.3))
    tf_s18 = tb_s18.text_frame
    tf_s18.word_wrap = True
    p = tf_s18.paragraphs[0]
    p.text = "Three-Tier Architectural Layers:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    arch_layers = [
        ("1. Client Tier (Presentation):", "Standard web browsers (Chrome, Edge, Firefox) on Desktop PCs at the Barangay Hall, laptops at the Health Center, and smartphones during field visits. Residents access the public portal on their personal mobile devices."),
        ("2. Application Tier (Logic):", "Apache Web Server and PHP 8.x executing business rules, role-based session control, Haversine proximity calculations, report generation, and sanitized SQL transactions."),
        ("3. Data Tier (Persistence):", "MySQL / MariaDB database securely storing user records, household profiles, resident health index cards, GPS visit audit logs, and ISO evaluation data.")
    ]
    for l_name, l_desc in arch_layers:
        p1 = tf_s18.add_paragraph()
        p1.text = f"\n{l_name}"
        p1.font.name = "Arial"
        p1.font.size = Pt(12)
        p1.font.bold = True
        p1.font.color.rgb = C_EMERALD

        p2 = tf_s18.add_paragraph()
        p2.text = l_desc
        p2.font.name = "Arial"
        p2.font.size = Pt(10.5)
        p2.font.color.rgb = C_SLATE_DARK

    fig7_path = os.path.join(FIGURES_DIR, 'figure7_architecture.png')
    if os.path.exists(fig7_path):
        s18.shapes.add_picture(fig7_path, Inches(5.5), Inches(1.6), width=Inches(7.0))

    # =========================================================================
    # SLIDE 19: SYSTEM EVALUATION (ISO 25010 RESULTS)
    # =========================================================================
    s19 = prs.slides.add_slide(blank_layout)
    add_header(s19, "Chapter III: Results & Discussion", "System Evaluation Results (ISO 25010 Standards)")

    # Left text
    tb_s19 = s19.shapes.add_textbox(Inches(0.8), Inches(1.5), Inches(5.0), Inches(5.3))
    tf_s19 = tb_s19.text_frame
    tf_s19.word_wrap = True
    p = tf_s19.paragraphs[0]
    p.text = "Empirical Evaluation Overview:"
    p.font.name = "Arial"
    p.font.size = Pt(14)
    p.font.bold = True
    p.font.color.rgb = C_DARK_GREEN

    eval_notes = [
        "• Evaluation Standard: ISO/IEC 25010 Software Quality Standards (24 questionnaire items across 8 characteristics).",
        "• Respondents (N = 10):",
        "   - 5 IT Experts (ISAT U CICT Faculty members checking code, database security, and technical architecture).",
        "   - 5 Domain Experts (Punong Barangay, Rural Health Midwife, and 3 active Barangay Health Workers).",
        "• Rating Instrument: 5-Point Likert Scale (4.21 - 5.00: Excellent).",
        "• Overall Weighted Mean: 4.68 ('Excellent').",
        "• Functional Suitability achieved highest rating (4.82), demonstrating complete alignment with barangay health needs."
    ]
    for en in eval_notes:
        p = tf_s19.add_paragraph()
        p.text = en
        p.font.name = "Arial"
        p.font.size = Pt(11)
        p.font.color.rgb = C_SLATE_DARK

    # Right: Results Table
    iso_shape = s19.shapes.add_table(10, 3, Inches(6.0), Inches(1.6), Inches(6.5), Inches(5.0))
    iso_t = iso_shape.table
    iso_t.columns[0].width = Inches(3.4)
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
    # SLIDE 20: THANK YOU & Q&A
    # =========================================================================
    s20 = prs.slides.add_slide(blank_layout)
    bg20 = s20.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(7.5))
    bg20.fill.solid()
    bg20.fill.fore_color.rgb = C_DARK_GREEN
    bg20.line.fill.background()

    tb20 = s20.shapes.add_textbox(Inches(1.5), Inches(1.8), Inches(10.333), Inches(4.0))
    tf20 = tb20.text_frame
    tf20.word_wrap = True

    p = tf20.paragraphs[0]
    p.text = "MARAMING SALAMAT PO!"
    p.font.name = "Arial"
    p.font.size = Pt(44)
    p.font.bold = True
    p.font.color.rgb = C_GOLD
    p.alignment = PP_ALIGN.CENTER

    p = tf20.add_paragraph()
    p.text = "Barangay Health Worker Management System (BHWMS)\nFeaturing Public Community Health Services Portal"
    p.font.name = "Arial"
    p.font.size = Pt(22)
    p.font.bold = True
    p.font.color.rgb = C_WHITE
    p.alignment = PP_ALIGN.CENTER

    p = tf20.add_paragraph()
    p.text = "\nBarangay Pasil, Municipality of New Lucena, Province of Iloilo\nInquiries, Deliberations & Technical Q&A"
    p.font.name = "Arial"
    p.font.size = Pt(15)
    p.font.color.rgb = RGBColor(167, 243, 208)
    p.alignment = PP_ALIGN.CENTER

    return prs

if __name__ == '__main__':
    deck = create_deck()
    out1 = 'd:/xampp/htdocs/BHWMS/PPT-CAPs.pptx'
    out2 = 'd:/xampp/htdocs/BHWMS/BHWMS_Capstone_Presentation.pptx'

    # Save to both paths
    deck.save(out1)
    deck.save(out2)
    print(f"SUCCESS: Generated {len(deck.slides)} slides!")
    print(f"Saved to: {out1}")
    print(f"Saved to: {out2}")
