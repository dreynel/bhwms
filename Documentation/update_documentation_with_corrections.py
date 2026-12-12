# -*- coding: utf-8 -*-
"""
Script to apply corrections from Documentation/corrections/
- Corrections-for-your-Chapter-I.docx -> Chapter I
- Suggested-Chapter-II.docx -> Chapter II
- Updates build_complete_simple_manuscript.py
- Updates BHWMS_Capstone_Manuscript_Chapters_1-3.md
- Rebuilds BHWMS_Capstone_Manuscript_Chapters_1-3.docx
"""
import os
import re

ch1_code = '''    # =========================================================================
    # CHAPTER I: INTRODUCTION
    # =========================================================================
    add_h1("Chapter I\\nINTRODUCTION")

    add_h2("Background of the Study")
    add_body(
        "Primary healthcare at the community level requires organized information about households, residents, and health-related activities. "
        "Barangay Health Workers (BHWs) help connect families with available health services through community education, household visits, "
        "basic monitoring, and referrals. The World Health Organization (2018) recognizes the contribution of community health workers to accessible "
        "primary healthcare and emphasizes the importance of appropriate supervision, information, and support systems."
    )
    add_body(
        "In Barangay Pasil, Municipality of New Lucena, Province of Iloilo, community health activities cover seven zones: "
        "Zone 1 (Sitio Turil), Zone 2 (Sitio Ubos), Zone 3 (Sitio Takas), Zone 4 (Sitio Bangga), Zone 5 (Sitio Kakugnan), "
        "Zone 6 (Sitio Kigyan), and Zone 7 (Sitio Kanyugan). BHWs assist in gathering household and resident information, documenting "
        "community health concerns, conducting home visits, and monitoring maternal and child health-related activities. "
        "The volume and distribution of these records make organized documentation important to barangay health station operations."
    )
    add_body(
        "The existing manual procedures described for Barangay Pasil rely on notebooks, index cards, and paper-based records. "
        "These materials are vulnerable to misplacement and physical damage, while retrieving a resident's previous information may "
        "require searching multiple records. Recording field visits and consolidating information for periodic reports also demand "
        "repeated manual work. In addition, the absence of a centralized resident-facing channel limits the organized submission of "
        "home visit requests and dissemination of health notices."
    )
    add_body(
        "These concerns indicate a need for a system that connects household registration, resident health profiling, service requests, "
        "field visit records, and health station reporting. A centralized database can help reduce fragmented recordkeeping by organizing "
        "related information for authorized retrieval and updating (Coronel & Morris, 2016). A role-based approach is also necessary "
        "because barangay officials, BHWs, and residents require different levels of access to personal and health-related information."
    )
    add_body(
        "To address these concerns, the researchers propose the Barangay Health Worker Management System (BHWMS), a responsive web-based "
        "application intended for Barangay Pasil. The proposed system will maintain household and resident health profiles, provide distinct "
        "user access roles, allow authenticated residents to view health notices and submit home visit requests, support the scheduling and "
        "tracking of field visits with location verification, maintain digitized maternal care and child immunization forms, and generate "
        "summary reports. The system will also undergo software quality evaluation based on the ISO 25010 standard."
    )
    add_body(
        "The proposed system is intended to support record organization, coordination, and administrative monitoring rather than replace "
        "professional clinical judgment. In particular, location verification will assess the proximity of a reporting device to a recorded "
        "household location; it will not, by itself, establish that a healthcare service was completed. The project seeks to provide a practical "
        "information management tool aligned with the activities of barangay health workers and the needs of the community."
    )

    add_h2("Objectives of the Study")
    add_body(
        "The main objective of the study is to develop and evaluate the Barangay Health Worker Management System (BHWMS) "
        "for Barangay Pasil, New Lucena.",
        indent=True
    )
    add_body("Specifically, the study aims to:", indent=True)
    add_obj_item("1. design and develop a centralized database for household records and resident health profiles;")
    add_obj_item("2. implement user accounts with distinct access roles for barangay officials, health workers, and residents;")
    add_obj_item("3. provide an authenticated online portal for residents to view health notices and submit home visit requests;")
    add_obj_item("4. establish a scheduling and tracking module for field visits with location verification;")
    add_obj_item("5. create digitized health forms for maternal care and child immunization records;")
    add_obj_item("6. generate automated summary reports for barangay health station operations; and")
    add_obj_item("7. evaluate the software quality of the developed system based on the ISO 25010 standard.")

    add_h2("Conceptual Framework of the Study")
    add_body(
        "The study adopts the Input–Process–Output (IPO) model to present the data entered into the proposed system, "
        "the operations performed using those data, and the intended project output. Figure 1 shows the conceptual framework "
        "of the Barangay Health Worker Management System.",
        indent=True
    )

    add_figure("1", "Conceptual Framework of the Study", "Documentation/figures/figure1_ipo.png", width_in=6.0)

    add_body(
        "The input component consists of the information supplied by authorized users, including account details, household profiles, "
        "resident health information, home visit requests, field visit details, and maternal and child health records. These data are necessary "
        "for the system to perform the functions identified in the objectives."
    )
    add_body(
        "The process component represents the functions of the proposed system. It includes recording and retrieving household and resident "
        "profiles, controlling access according to user roles, presenting health notices and receiving resident home visit requests, "
        "organizing and tracking field visits with location proximity checking, maintaining digitized health forms, and preparing "
        "summary reports from recorded information."
    )
    add_body(
        "The output component is the Barangay Health Worker Management System (BHWMS), a proposed web-based information system for "
        "Barangay Pasil. Following development, the system will be evaluated using the ISO 25010 software quality model. The evaluation is "
        "a research activity and is therefore discussed separately from the operational IPO components."
    )

    add_h2("Definition of Terms")
    add_body(
        "The following terms are defined conceptually and operationally to clarify their meanings and applications in the proposed study.",
        indent=True
    )

    terms_definitions = [
        ("Barangay Health Worker (BHW)",
         "Community health workers are individuals who perform health-related functions within communities and support access to primary healthcare services (World Health Organization, 2018).",
         "In this study, Barangay Health Worker (BHW) refers to an authorized user who records household and resident information, documents field visits, and maintains relevant maternal and child health records."),
        ("Centralized Database",
         "A database is an organized collection of related data designed to support efficient storage, management, and retrieval of information (Coronel & Morris, 2016).",
         "In this study, centralized database refers to the repository of household profiles, resident records, user accounts, service requests, field visit records, and other information maintained by BHWMS."),
        ("Child Immunization Record",
         "Immunization records document vaccinations administered and support monitoring of immunization services (World Health Organization, 2020).",
         "In this study, child immunization record refers to the digital form used to record and retrieve immunization-related information of children registered in the system."),
        ("Field Visit Tracking",
         "Tracking involves monitoring the status and progress of activities through recorded information within an information system (Laudon & Laudon, 2020).",
         "In this study, field visit tracking refers to the system function for organizing scheduled BHW visits and recording their status and related field information."),
        ("Geolocation",
         "Geographic information systems use spatially referenced information, including geographic coordinates, to represent and analyze locations (Longley et al., 2015).",
         "In this study, geolocation refers to the coordinates associated with a registered household and those reported by a BHW's device for assessing location proximity during a field visit."),
        ("Household Profile",
         "A household is a person or group of persons occupying a housing unit under shared living arrangements for census purposes (Philippine Statistics Authority, 2020).",
         "In this study, household profile refers to the electronic record of a household in Barangay Pasil, including its identifying information, location, and associated residents."),
        ("Maternal Care Record",
         "Maternal healthcare includes care and monitoring relating to pregnancy, childbirth, and the postnatal period (World Health Organization, 2016).",
         "In this study, maternal care record refers to the digitized form used by authorized users to record and retrieve maternal health monitoring information."),
        ("Resident Health Portal",
         "A web-based information system enables authorized users to access information and services through a web browser (Laudon & Laudon, 2020).",
         "In this study, resident health portal refers to the authenticated interface through which registered residents can view health notices and submit home visit requests."),
        ("Role-Based Access Control",
         "Role-based access control assigns system permissions according to defined user roles (Sandhu et al., 1996).",
         "In this study, role-based access control refers to the restriction of system functions according to the accounts of the Punong Barangay, Barangay Secretary, Barangay Health Worker, and Barangay Resident."),
        ("Scheduling",
         "Scheduling involves arranging activities and allocating time or resources to planned tasks (Laudon & Laudon, 2020).",
         "In this study, scheduling refers to the system function intended to organize BHW field visits; the detailed handling of requests and visit schedules will be established during requirements validation."),
        ("Service Request",
         "An information system can record requests for organizational services and support the monitoring of their processing (Laudon & Laudon, 2020).",
         "In this study, service request refers to a home visit request submitted by an authenticated resident through BHWMS."),
        ("Summary Report",
         "Reports present organized information to support operational monitoring and managerial decision-making (Laudon & Laudon, 2020).",
         "In this study, summary report refers to an automatically generated compilation of information from recorded barangay health station activities.")
    ]

    for term, conc_def, oper_def in terms_definitions:
        add_definition(term, conc_def)
        add_body(oper_def, indent=True)

    add_h2("Significance of the Study")
    add_body(
        "The proposed Barangay Health Worker Management System is expected to benefit the following:",
        indent=True
    )
    add_body(
        "Punong Barangay and Barangay Council. The system may provide organized information on recorded community health activities "
        "and household profiles to support administrative oversight and planning.",
        indent=True
    )
    add_body(
        "Barangay Secretary. The system may facilitate the organization of health worker assignments, resident requests, "
        "and field visit records for administrative coordination.",
        indent=True
    )
    add_body(
        "Barangay Health Workers. The system may simplify the recording and retrieval of household and resident profiles, "
        "the documentation of field visits, and the maintenance of maternal and child health information.",
        indent=True
    )
    add_body(
        "Barangay Residents and Families. The authenticated resident portal may provide a convenient means of viewing barangay health "
        "notices and submitting home visit requests.",
        indent=True
    )
    add_body(
        "Barangay Health Station Personnel. The system may assist in consolidating recorded health-related information and preparing "
        "summary reports for operational monitoring.",
        indent=True
    )
    add_body(
        "Future Researchers. The study may serve as a reference for future projects involving community health information management, "
        "resident portals, and field visit tracking.",
        indent=True
    )

    add_h2("Scope and Limitations of the Study")
    add_body(
        "This study focuses on the proposed development and evaluation of the Barangay Health Worker Management System (BHWMS), "
        "a web-based application intended to organize household and resident health information and support the documentation "
        "and coordination of barangay health-related activities. The project addresses the management of records, home visit requests, "
        "field visit information, maternal and child health forms, and health station summary reports.",
        indent=True
    )
    add_body(
        "The proposed system is intended for Barangay Pasil, Municipality of New Lucena, Province of Iloilo, covering its seven zones and sitios. "
        "Its users will include the Punong Barangay as system administrator, the Barangay Secretary, authorized Barangay Health Workers, "
        "and registered barangay residents. Each user group will access functions appropriate to its assigned role.",
        indent=True
    )
    add_body(
        "The system will include a centralized database for household records and resident health profiles; user accounts with distinct access roles; "
        "an authenticated resident portal for viewing health notices and submitting home visit requests; a field visit scheduling and tracking module "
        "with location verification; digitized maternal care and child immunization forms; and automated summary reports for barangay health station operations. "
        "The system will be evaluated based on the ISO 25010 standard. Detailed rules for the scheduling and handling of resident home visit requests "
        "will be finalized during requirements validation without changing the stated objectives.",
        indent=True
    )
    add_body(
        "The application will be accessed through a web browser on a compatible desktop computer, laptop, tablet, or smartphone. Authorized users "
        "will sign in using their registered accounts to access their respective system functions. Access to the server and location-related "
        "functions will depend on the availability of network connectivity, device capabilities, and the necessary permissions.",
        indent=True
    )
    add_body(
        "The proposed system will not provide clinical diagnosis, medical prescriptions, or automated treatment recommendations. "
        "It is designed for information management and documentation rather than direct clinical decision-making.",
        indent=True
    )
    add_body(
        "The system will not include a full hospital or rural health unit electronic medical record system, laboratory information management, "
        "pharmacy inventory management, or integration with external hospital and government health information systems. "
        "These functions fall outside the seven objectives of the project.",
        indent=True
    )
    add_body(
        "The resident portal will be limited to authenticated access to health notices and home visit requests. Independent resident selection "
        "of confirmed appointment slots, automated booking confirmation, and a comprehensive clinic appointment management service are not "
        "established features of the proposal.",
        indent=True
    )
    add_body(
        "Location verification will be limited to comparing reported device coordinates with a recorded household location. The result may be "
        "affected by GPS accuracy, device settings, and environmental conditions; proximity alone cannot prove that a health service was completed.",
        indent=True
    )
    add_body(
        "The project will not include automated SMS messaging, emergency dispatch, ambulance coordination, or a native mobile application "
        "distributed through an app store. The system will instead operate through a responsive web interface and its available in-system functions.",
        indent=True
    )
'''

ch2_code = '''    # =========================================================================
    # CHAPTER II: REVIEW OF RELATED LITERATURE AND STUDIES
    # =========================================================================
    add_h1("Chapter II\\nREVIEW OF RELATED LITERATURE AND STUDIES")
    add_body(
        "This chapter presents literature and empirical studies that provide the legal, organizational, and technical foundations "
        "for the proposed Barangay Health Worker Management System (BHWMS) in Barangay Pasil, New Lucena, Iloilo.",
        indent=True
    )

    add_h2("Barangay Health Workers and Community-Based Primary Health Care")
    add_body(
        "The Barangay Health Workers' Benefits and Incentives Act of 1995 (Republic Act No. 7883) recognizes accredited barangay health workers "
        "as community members who voluntarily provide primary health care services after appropriate training and accreditation. The law situates "
        "their contribution within a primary health care approach emphasizing community participation, health education, and access to essential "
        "services. This legal framework establishes that BHWs are not merely clerical personnel; they form part of the community-level mechanism "
        "for connecting residents with preventive and basic health services. Their responsibilities must therefore be supported by organized "
        "information, appropriate supervision, and dependable means of documenting activities."
    )
    add_body(
        "The World Health Organization (2018) explains that community health worker programmes depend on clear responsibilities, supportive "
        "supervision, integration with the formal health system, and practical arrangements for collecting and using service information. "
        "Its guideline recommends that community health workers document routine services and use relevant health data, including information "
        "collected through mobile technologies, while avoiding unnecessary reporting burdens. This principle is particularly applicable to household "
        "visits, maternal monitoring, and childhood immunization follow-up, where workers must retrieve prior information and record subsequent encounters. "
        "A digital system should assist these responsibilities without transforming BHWs into independent diagnosticians or imposing excessive data-entry tasks."
    )
    add_body(
        "For the proposed BHWMS, the foregoing principles support an information system focused on community profiling, household-based records, "
        "field activity documentation, and the coordination of resident requests. The system is intended to facilitate the administrative and "
        "monitoring functions of authorized barangay personnel. It does not replace clinical judgment, health professional supervision, or the "
        "established service responsibilities of the rural health unit. Its usefulness will depend on whether the encoded information is accurate, "
        "current, accessible to authorized users, and appropriate to the actual workflow of Barangay Pasil."
    )

    add_h2("Digital Health Information Management and Continuity of Records")
    add_body(
        "The World Health Organization (2019) describes digital health interventions as tools that may strengthen the organization and delivery "
        "of health services when they are selected for a defined health-system need. Digital systems can support the recording and transmission "
        "of information, communication among workers, and monitoring of service delivery. Nevertheless, the guideline emphasizes that digital "
        "technology cannot compensate for weaknesses in health services by itself. Infrastructure, training, data governance, and workable "
        "operational procedures remain necessary. Accordingly, the introduction of a database should not be interpreted as automatic proof of improved health outcomes."
    )
    add_body(
        "The World Health Organization's Global Strategy on Digital Health 2020–2027 (2025) further emphasizes the coordination of organizational, "
        "human, financial, and technological resources. In the context of barangay-level administration, this means that a digital health information "
        "system should be designed around the people who maintain the records and the decisions those records are expected to support. Household and "
        "resident data have continuing value only when personnel can update them consistently and distinguish historical entries from current information. "
        "Information that is scattered among independent paper forms or unlinked digital files may be difficult to reconcile when a resident changes "
        "household, a follow-up visit is needed, or an official report must be prepared."
    )
    add_body(
        "BHWMS will therefore organize the relationship among household profiles, individual residents, health observations, service requests, "
        "visit schedules, and visit records. A centralized arrangement is intended to reduce unnecessary repetition of demographic information "
        "and make prior entries retrievable within the permissions of each user role. This design does not imply that the proposed system will become "
        "a complete electronic medical record or a replacement for municipal and national health information systems. Rather, it will support "
        "the defined barangay-level administrative functions in the seven zones of Barangay Pasil."
    )

    add_h2("Household Profiling and Relational Data Organization")
    add_body(
        "Household profiling requires a distinction between the physical household and the persons residing in it. A household may have relatively "
        "stable attributes such as an assigned zone, address, sanitation facilities, and recorded location, whereas an individual resident has demographic "
        "and health-related information that may change over time. When these two kinds of information are stored without a clear relationship, the same "
        "household details may be repeatedly encoded for every family member. Repetition increases the opportunity for inconsistent addresses, "
        "duplicated profiles, and incomplete updates."
    )
    add_body(
        "Relational database design addresses these problems by representing different entities in related tables and linking records through identifiers. "
        "In the proposed system, the household record will be created before resident profiles are associated with it. The household head will be "
        "identified from among the registered members, rather than being treated as a separate household independent of its occupants. This sequence "
        "is consistent with the original objective of developing a centralized database for household records and resident health profiles. It also "
        "permits the BHW to distinguish the information needed to locate a household from the information required to monitor an individual resident."
    )
    add_body(
        "Data integrity requires more than placing information in a relational database. The system should apply suitable validation, maintain "
        "consistent household and resident identifiers, and restrict editing privileges according to user responsibilities. Changes to resident "
        "information should not silently erase previous service records. The usefulness of the database will ultimately be assessed through "
        "accurate retrieval, coherent relationships among records, and the ability to produce the summary information required by barangay health personnel."
    )

    add_h2("Role-Based Access Control and Protection of Health Information")
    add_body(
        "The Data Privacy Act of 2012 (Republic Act No. 10173) governs the processing of personal information in public and private information "
        "systems in the Philippines. Its principles of transparency, legitimate purpose, and proportionality require organizations to identify why "
        "information is collected, limit processing to lawful and declared purposes, and avoid collecting data that are unnecessary for those purposes. "
        "Health-related information receives particular protection because its unauthorized disclosure may affect the privacy and welfare of individuals. "
        "For a barangay health information system, privacy considerations must be reflected in the design of accounts, screens, reports, and data handling "
        "procedures rather than being treated only as a general statement in the manuscript."
    )
    add_body(
        "Role-based access control provides a way to assign system functions according to responsibilities. BHWMS identifies four intended user groups: "
        "the Punong Barangay as administrator, the Barangay Secretary, Barangay Health Workers, and registered residents. These groups require "
        "different levels of access. Administrative personnel may need aggregate operational reports and user management functions, while health workers "
        "need access to authorized household and visit records relevant to their assignments. Residents require access to the notices and request "
        "functions of their own portal, without obtaining unrestricted access to the personal health information of other households."
    )
    add_body(
        "The National Privacy Commission's guidance under the Data Privacy Act reinforces the need for lawful processing, data minimization, "
        "accountability, and suitable safeguards. In practical terms, the proposed system should protect authentication credentials, validate "
        "user permissions on the server, and avoid displaying identifiable health information in public announcements or broadly accessible reports. "
        "The mere presence of a login screen does not establish privacy compliance. The design and subsequent evaluation must consider whether "
        "each user can perform authorized tasks while being prevented from viewing or changing records outside the assigned role."
    )

    add_h2("Resident Portals, Health Notices, and Service Requests")
    add_body(
        "Community health communication depends on whether residents can obtain timely and understandable information about available services. "
        "Health notices may concern immunization activities, maternal care schedules, or barangay health announcements. A resident portal provides "
        "an additional means of distributing such information through a web browser. However, the availability of an online portal does not remove "
        "the need for conventional communication channels for households with limited connectivity, low digital literacy, or no suitable device."
    )
    add_body(
        "The WHO (2019) guideline on digital interventions highlights that the feasibility and acceptability of digital tools depend on the setting "
        "in which they are introduced. For resident-facing services, this implies that requests should be simple to submit and sufficiently structured "
        "for barangay personnel to understand what assistance is being sought. Authentication may help associate a request with a registered resident, "
        "but it should not be interpreted as clinical verification of the information submitted. Similarly, a request received through a portal "
        "should not be represented as a confirmed medical appointment unless the actual scheduling and confirmation process has been established."
    )
    add_body(
        "Under the stated objectives, BHWMS will provide an authenticated portal through which residents may view health notices and submit home visit "
        "requests. The system will support the administrative recording and tracking of those requests. The detailed sequence for selecting dates, "
        "confirming visits, and handling conflicting schedules will be specified in the system requirements after consultation with intended users. "
        "At the proposal stage, it is sufficient to establish that the portal will facilitate communication and request submission without assuming "
        "a finalized appointment-booking mechanism."
    )

    add_h2("Field Visit Scheduling, Activity Documentation, and Location Information")
    add_body(
        "Field visits are an important means of bringing community health services to households that may require follow-up. A scheduling module "
        "can help health workers and coordinators organize planned visits, identify assigned households, and review activities that remain pending. "
        "A visit log, in turn, can record when a visit was entered into the system and what observations or actions were documented. The scheduling "
        "record and the completed activity record serve different purposes: one concerns an intended activity, while the other records information "
        "submitted after an encounter."
    )
    add_body(
        "Geolocation may supplement field documentation by recording the coordinates reported by a device when a worker submits a visit entry. "
        "Geographic distance can be calculated between the reported device location and a stored household location, for example by applying a "
        "great-circle distance calculation. Such a calculation provides an estimate of proximity; it does not independently prove that a health worker "
        "met the intended resident, delivered the required service, or completed all clinical and administrative tasks. Browser permission settings, "
        "location accuracy, inaccurate household coordinates, and deliberate manipulation may affect the result."
    )
    add_body(
        "The proposed BHWMS will include scheduling and tracking of field visits with location verification, as specified in its objectives. "
        "Location information should therefore be described as supporting proximity checking and review of field entries, not as an infallible "
        "certification of service completion. Visit records will remain dependent on proper data entry and the barangay's established supervision "
        "procedures. This distinction will help ensure that the technical capability is presented accurately in the system design and evaluation."
    )

    add_h2("Maternal Care, Childhood Immunization, and Digitized Health Forms")
    add_body(
        "Maternal and child health monitoring requires the continuing documentation of services and follow-up needs. Paper-based records may contain "
        "repeated demographic information, dates of contact, and observations recorded by different personnel. When these records are separated or "
        "difficult to retrieve, a health worker may need additional time to establish what information has already been recorded. Digitized forms "
        "can organize entries in a consistent format and allow authorized personnel to review the history associated with a resident or household."
    )
    add_body(
        "The WHO (2018) guideline identifies routine data collection and use as an element of community health worker programmes, while the WHO (2019) "
        "digital health guideline addresses the potential of digital systems to assist service coordination and health worker activities. These sources "
        "support the use of structured records, but they do not imply that an application can determine immunization eligibility, diagnose pregnancy "
        "complications, or replace the decisions of licensed health professionals. Appropriate record design must therefore separate documented "
        "information from clinical interpretation."
    )
    add_body(
        "For BHWMS, digitized maternal care and child immunization forms will be included as record-keeping modules. Their primary function will be "
        "to help authorized workers encode, retrieve, and organize the relevant information used in barangay health monitoring. The exact data fields "
        "should correspond to the forms and procedures accepted by the local health service. The proposed project will not independently prescribe "
        "treatment or create a separate clinical decision-making system."
    )

    add_h2("Automated Summary Reporting and Administrative Monitoring")
    add_body(
        "Summary reports translate individual records into information that may support routine monitoring and administrative planning. Examples include "
        "counts of profiled households, residents recorded in designated categories, scheduled and documented field visits, and the status of submitted "
        "service requests. In a manual environment, compiling such information may require repeatedly counting entries across different registers. "
        "A digital system can aggregate records according to defined criteria, provided that the source data are accurate and the report rules are clear."
    )
    add_body(
        "WHO (2018) emphasizes that routine information collected by community health workers should be useful for service improvement and feedback. "
        "Likewise, WHO (2019) recognizes digital reporting as a potentially valuable component of health system strengthening. Reports should therefore "
        "be designed around actual information needs rather than the availability of charts alone. A dashboard displaying incorrect or outdated entries "
        "may mislead administrators more efficiently than a paper report. Reporting functions must preserve the distinction between recorded activity, "
        "planned activity, and verified outcomes."
    )
    add_body(
        "The proposed BHWMS will generate automated summary reports for barangay health station operations. This function will draw from the centralized "
        "household, resident, visit, and request records identified in the project objectives. Reports will be intended for authorized barangay personnel "
        "and should present aggregate information wherever individual identifiers are not required. Their accuracy will depend on validation of source "
        "entries and correct implementation of counting and filtering rules."
    )

    add_h2("Software Quality Evaluation under ISO/IEC 25010")
    add_body(
        "ISO/IEC 25010 provides a structured model for specifying and evaluating software product quality. The 2011 edition identifies eight product "
        "quality characteristics, whereas ISO/IEC 25010:2023 identifies nine. Because the original BHWMS manuscript uses the eight-characteristic model, "
        "the proposal must consistently state the edition selected for evaluation. Using terminology from both editions without explanation may produce "
        "an inconsistent instrument and interpretation of results."
    )
    add_body(
        "For a community health information system, functional suitability concerns whether the implemented functions satisfy defined requirements. "
        "Performance efficiency concerns system responsiveness and resource use; compatibility addresses operation with other environments or systems "
        "where relevant; usability concerns the ease with which intended users can complete tasks; reliability concerns dependable operation; security "
        "concerns protection against unauthorized access and modification; maintainability concerns the ease of correcting and improving the application; "
        "and portability concerns its ability to operate in specified environments. These are quality characteristics, not guaranteed outcomes of development."
    )
    add_body(
        "The BHWMS proposal will evaluate the developed system using the ISO/IEC 25010 standard identified in its objectives. For consistency with the "
        "original manuscript's eight-characteristic framework, the 2011 edition may be used explicitly, provided that the final instrument and Chapter III "
        "methodology follow that edition. Questionnaire responses can assess perceptions of software quality, but claims about technical security, "
        "performance, or functional correctness should also be supported by appropriate system tests. Evaluation results must be presented only after "
        "data have been collected and analyzed."
    )

    add_h2("Related Studies")

    add_h3("Community Health Information and Tracking System (CHITS) in the Philippines")
    add_body(
        "Ongkeko et al. (2016) examined the development and sustained implementation of the Community Health Information and Tracking System (CHITS), "
        "a pioneering electronic medical record system in the Philippines. The researchers employed a case study approach to describe the system's "
        "development and eight years of implementation from 2004 to 2012. They used the human, organization, and technology fit perspective to examine "
        "factors that supported or constrained adoption. The study is particularly relevant because it addresses a health information system used in "
        "Philippine primary care settings rather than a general-purpose administrative application."
    )
    add_body(
        "The researchers reported benefits attributed to CHITS, including improved data quality, streamlined records management, greater efficiency, "
        "and improved morale among government health workers. They also identified continuing difficulties involving technical sustainability, "
        "changing user requirements, information exchange standards, electricity, and connectivity. These findings show that local ownership and "
        "participation are important to the continued use of a health information system. They also caution against treating installation as the final measure of success."
    )
    add_body(
        "The proposed BHWMS shares CHITS' emphasis on organizing community health records and supporting routine information needs. Its narrower "
        "barangay-level design will additionally emphasize household-first profiling, resident requests, BHW assignments, and documented field visits. "
        "The CHITS study does not establish that the exact combination of these functions is absent from all other systems; instead, it provides "
        "evidence that the quality of implementation depends on alignment with the needs of frontline users and the sustainability of local operations."
    )

    add_h3("Real-time Regular Routine Reporting for Health (R4Health)")
    add_body(
        "Hamoy et al. (2016) investigated the implementation of Real-time Regular Routine Reporting for Health (R4Health), a mobile health reporting "
        "initiative introduced in 246 isolated and disadvantaged municipalities in the Philippines. The system was designed to collect information "
        "on routine services at rural health facilities, aggregate the data, and display reports for programme managers. The researchers gathered "
        "information through surveys, focus group discussions, participant observation, and project document review. Quantitative information was "
        "summarized descriptively, while qualitative material was analyzed for recurring themes."
    )
    add_body(
        "During a nine-month observation period, the researchers reported 515,855 submitted reports corresponding to 48,856 patient transactions. "
        "They concluded that the system demonstrated the viability of mobile reporting as an alternative to some paper-based practices. At the same time, "
        "they identified overlaps with existing government reporting requirements, which could create duplicate work rather than reduce it. Their findings "
        "underscore the importance of ensuring that a new reporting application fits existing workflows and does not require health workers to encode "
        "the same information repeatedly across multiple systems."
    )
    add_body(
        "R4Health is relevant to the BHWMS objective of generating automated summary reports. It provides a Philippine implementation example showing "
        "both the potential and operational challenges of electronic reporting. However, R4Health primarily concerns routine reporting across facilities, "
        "whereas BHWMS will focus on household and resident records, requests, visit scheduling, and community-level monitoring in Barangay Pasil. "
        "The proposed system should therefore keep reporting requirements proportionate to the barangay's actual data collection responsibilities."
    )

    add_h3("Electronic Medical Record Adoption in Rural Health Facilities in Western Visayas")
    add_body(
        "Acacio-Claro et al. (2024) investigated the use of electronic medical records in six rural primary health facilities in Western Visayas before "
        "and during the COVID-19 pandemic. Their study analyzed more than 270,000 electronic medical record usage-log entries. The researchers examined "
        "the amount of time users interacted with the system during work hours and compared patterns of feature use. This approach is significant because "
        "it evaluates actual usage behavior rather than relying exclusively on user satisfaction questionnaires."
    )
    add_body(
        "The findings showed substantial variation in the duration and depth of electronic medical record use across the participating rural health units. "
        "Some users demonstrated broader adoption of system features, while others relied primarily on basic functions. The researchers also observed "
        "changes in feature use during the pandemic, indicating that external service conditions may influence how health personnel interact with a digital "
        "system. They concluded that adoption can progress differently among users and recommended further investigation of factors affecting sustained and complete use."
    )
    add_body(
        "This study is directly relevant to BHWMS because it concerns rural health facilities in the same Philippine region as Barangay Pasil. It supports "
        "the need for understandable interfaces, practical training, and evaluation of whether users can perform intended tasks. Its results do not "
        "demonstrate that BHWMS will achieve the same usage patterns, nor do they evaluate the particular features proposed for Barangay Pasil. They instead "
        "provide an empirical basis for considering user adoption and feature utilization during the development and evaluation of a localized system."
    )

    add_h3("Community Health Workers and Mobile Technology: A Systematic Review")
    add_body(
        "Braun et al. (2013) conducted a systematic review of research on community health workers using mobile technology for health service delivery. "
        "The review included 25 full-text studies and examined how mobile tools were used, what kinds of health services they supported, and what organizational "
        "outcomes were reported. The authors found applications in maternal and child health, HIV-related services, reproductive health, and other community "
        "health activities. Common uses included field data collection, alerts, reminders, health education, and communication among workers."
    )
    add_body(
        "The review identified evidence suggesting that mobile tools can support service efficiency, quality, and programme monitoring. However, the included "
        "studies varied in methods, scale, and outcome measurement, and many represented small-scale or preliminary implementations. Consequently, the results "
        "support the practical potential of mobile technology but do not establish uniform improvements in clinical outcomes across settings. The importance "
        "of this review lies in its examination of real community health worker activities rather than technology features considered in isolation."
    )
    add_body(
        "For BHWMS, the review provides empirical support for making household records and visit-related information accessible through a mobile-friendly "
        "interface. It also reinforces the relevance of reminders, reporting, and field documentation. Because BHWMS is proposed as a responsive web "
        "application rather than a native mobile application, the review should be treated as evidence concerning the functions and work practices that "
        "digital tools may support, not as proof that the proposed web implementation will be equally effective."
    )

    add_h3("Feasibility and Effectiveness of Mobile Health Tools for Frontline Workers")
    add_body(
        "Agarwal et al. (2015) systematically reviewed the feasibility and effectiveness of mobile health strategies used by frontline health workers "
        "in developing countries. Their review covered 42 studies identified through searches of major research databases. The authors organized the "
        "findings around the feasibility of mobile tool use, training needs, and evidence of effectiveness. Five prominent application areas emerged: "
        "data collection and reporting, worker training and decision support, emergency referrals, work planning through alerts and reminders, and supervision and communication."
    )
    add_body(
        "The review found that frontline workers could use mobile tools after appropriate training and that digital data collection was associated in several "
        "studies with more prompt reporting, fewer errors, and improved completeness. Nevertheless, the authors emphasized that evidence for many health "
        "outcomes remained descriptive or inconclusive. The results therefore distinguish improvements in information handling from demonstrated improvements "
        "in health status. This distinction is important when assessing systems designed primarily for record management and service coordination."
    )
    add_body(
        "The proposed BHWMS is closely related to the data collection, work planning, and reporting functions discussed in the review. Its intended use by "
        "barangay health workers makes interface simplicity and training especially relevant. The study also indicates that software quality evaluation "
        "should not be interpreted as direct evidence of better maternal or child health outcomes. BHWMS will instead be assessed according to its defined "
        "software functions and quality characteristics, while broader health effects would require separate research."
    )

    add_h3("Technology Enabled Community Health Operations (TeCHO+) in Gujarat")
    add_body(
        "A mixed-methods evaluation of Technology Enabled Community Health Operations (TeCHO+) in Gujarat, India (2022) examined a mobile and web-based "
        "application used by frontline health workers for maternal and child health services. The platform supported real-time data entry, automated work "
        "planning, and alerts related to high-risk cases. The evaluation investigated changes in service coverage, reporting quality, and documentation time "
        "following the introduction of the system. Its setting provides a useful example of how a digital platform can be integrated into a large "
        "community health programme."
    )
    add_body(
        "The study is relevant because it considers not only whether the software contains specific functions but also how its introduction changes "
        "frontline documentation and work organization. Automated work planning and data entry are related to the BHWMS objectives involving field visit "
        "scheduling, digitized maternal and child health forms, and summary reporting. At the same time, the programme was implemented at a substantially "
        "larger scale and within a different national health system, so its findings cannot be transferred directly to a single Philippine barangay."
    )
    add_body(
        "The proposed BHWMS will not include the TeCHO+ programme's clinical decision-support functions unless separately specified and authorized. "
        "Its contribution will be more limited: organizing local records, documenting visits, providing a channel for resident requests, and assisting "
        "with administrative summaries. This comparison illustrates the importance of distinguishing features that are useful for operational "
        "coordination from advanced clinical functions that are outside the proposal's objectives."
    )

    add_h3("Digitally Enabled Community Health and Nutrition Workers in India")
    add_body(
        "A quasi-experimental evaluation published in 2022 examined a mobile data capture and job-aid application for community health and nutrition "
        "workers in Bihar and Madhya Pradesh, India. The researchers used pair-matched comparisons and repeated cross-sectional surveys to assess the "
        "timeliness of home visits and the provision of counselling to pregnant women and mothers of infants. This research design went beyond describing "
        "software development by comparing service delivery measures across intervention and comparison settings."
    )
    add_body(
        "The evaluation reported improvements in some activities directly controlled by frontline workers, including aspects of home visits and counselling, "
        "while noting that the effects differed by location and baseline service conditions. Importantly, the study did not find that all improvements in "
        "worker activities translated into corresponding improvements in household feeding practices. The findings demonstrate that a digital job aid can "
        "support certain operational tasks while remaining insufficient to address wider behavioral or health-system challenges on its own."
    )
    add_body(
        "This study is relevant to the BHWMS scheduling and visit tracking objective because it examines home visit timeliness as an observable service "
        "activity. However, the proposed BHWMS is not designed to reproduce the intervention, and its quality evaluation will not establish changes in "
        "maternal or child health outcomes. The study instead provides a basis for treating timely documentation and organized work planning as "
        "plausible operational benefits that must be tested rather than presumed."
    )

    add_h2("Comparison of Related Systems and Studies")
    add_body(
        "Table 1 summarizes the focus of the reviewed implementations and the planned functions of BHWMS. The table distinguishes explicitly reported "
        "functions from those not established in the available study descriptions. A blank classification does not mean that a system necessarily lacks the function.",
        indent=True
    )

    add_table_header("Table 1", "System Comparison of Related Systems with the Proposed System")

    table_comp = doc.add_table(rows=7, cols=6)
    table_comp.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(table_comp)

    col_widths_comp = [Inches(2.5), Inches(0.7), Inches(0.7), Inches(0.85), Inches(0.75), Inches(0.9)]
    for r in table_comp.rows:
        for i, w in enumerate(col_widths_comp):
            r.cells[i].width = w

    headers_comp = [
        "Features",
        "CHITS (2016)",
        "R4Health (2016)",
        "Western Visayas EMR (2024)",
        "TeCHO+ (2022)",
        "Proposed BHWMS"
    ]

    for idx, text in enumerate(headers_comp):
        cell = table_comp.cell(0, idx)
        set_cell_margins(cell, 80, 80, 80, 80)
        set_cell_background(cell, "F0F0F0")
        p = cell.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p.paragraph_format.line_spacing = 1.0
        r = p.add_run(text)
        r.bold = True
        r.font.name = 'Times New Roman'
        r.font.size = Pt(8.5)

    comp_rows = [
        ("1. Centralized household records and resident health profiles", "✗", "✗", "✗", "✗", "✓"),
        ("2. User accounts with distinct access roles for barangay officials, health workers, and residents", "✗", "✗", "✗", "✗", "✓"),
        ("3. Resident portal for viewing health notices and submitting home visit requests", "✗", "✗", "✗", "✗", "✓"),
        ("4. Field visit scheduling and tracking with location verification", "✗", "✗", "✗", "✗", "✓"),
        ("5. Digitized maternal care and child immunization records", "✓", "✗", "✗", "✓", "✓"),
        ("6. Automated summary reports for health operations", "✓", "✓", "✓", "✓", "✓")
    ]

    for row_idx, row_vals in enumerate(comp_rows):
        for col_idx, val in enumerate(row_vals):
            cell = table_comp.cell(row_idx + 1, col_idx)
            set_cell_margins(cell, 60, 60, 80, 80)
            p = cell.paragraphs[0]
            p.paragraph_format.line_spacing = 1.0
            if col_idx == 0:
                p.alignment = WD_ALIGN_PARAGRAPH.LEFT
                r = p.add_run(val)
                r.font.name = 'Times New Roman'
                r.font.size = Pt(9.0)
            else:
                p.alignment = WD_ALIGN_PARAGRAPH.CENTER
                r = p.add_run(val)
                r.font.name = 'Times New Roman'
                r.font.size = Pt(11.0)
                if col_idx == 5:
                    r.bold = True

    add_body(
        "Note. ✓ = Explicitly reported or implemented; ✗ = Not established or outside the primary focus of the system.",
        indent=False
    )

    add_h2("Synthesis")
    add_body(
        "The related literature establishes that the management of community health information involves organizational responsibilities, "
        "lawful handling of personal data, structured records, and usable tools for frontline workers. Republic Act No. 7883 and WHO guidance "
        "emphasize the role of community health workers in primary care and the importance of documenting services without creating unnecessary "
        "reporting burdens. Digital health guidelines further establish that technology must be aligned with actual service processes and supported "
        "by training, supervision, and data governance. These principles provide the conceptual basis for a barangay-level system that links households, "
        "residents, field activities, service requests, and administrative reporting.",
        indent=True
    )
    add_body(
        "The related studies provide empirical evidence concerning the implementation and use of health information technologies. Philippine studies "
        "of CHITS and R4Health document both the value of electronic records and reporting and the challenges of sustainability, duplication, and integration. "
        "The Western Visayas electronic medical record study demonstrates that use of digital features varies among rural health personnel, reinforcing "
        "the need for user-oriented design and practical evaluation. International reviews and programme evaluations further suggest that mobile-supported "
        "data collection and work planning can improve selected operational activities, although broader health outcomes are not guaranteed.",
        indent=True
    )
    add_body(
        "Taken together, these sources support the proposed BHWMS as a localized response to the record-keeping and coordination requirements identified "
        "in Barangay Pasil. The proposed project will integrate household and resident profiling, role-based access, resident notices and home visit "
        "requests, field visit scheduling with location checking, maternal and child health forms, and summary reporting. Its contribution will be "
        "evaluated against these defined objectives rather than through unsupported claims of uniqueness or clinical effectiveness. The literature "
        "and studies also indicate the need to keep location verification claims appropriately limited, protect sensitive records, and ensure that any "
        "scheduling procedure reflects the actual decisions of barangay personnel.",
        indent=True
    )
'''

ref_code = '''    # =========================================================================
    # REFERENCES
    # =========================================================================
    p_ref_hdr = doc.add_paragraph(style='Front Matter Heading')
    p_ref_hdr.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r_rh = p_ref_hdr.add_run("REFERENCES")
    r_rh.font.name = 'Times New Roman'
    r_rh.font.size = Pt(12)
    r_rh.bold = True

    references_list = [
        "Acacio-Claro, P. J., Estuar, M. R. J. E., Villamor, D. A. R., Bautista, M. C. G., Pulmano, C. E., & Sugon, Q. M., Jr. (2024). Understanding adoption of electronic medical records (EMRs) during a health emergency: An analysis of EMR usage logs from rural health facilities in the Philippines. Acta Medica Philippina, 58(22). https://doi.org/10.47895/amp.vi0.8911",
        "Agarwal, S., Perry, H. B., Long, L. A., & Labrique, A. B. (2015). Evidence on feasibility and effective use of mHealth strategies by frontline health workers in developing countries: Systematic review. Tropical Medicine & International Health, 20(8), 1003-1014. https://doi.org/10.1111/tmi.12525",
        "Braun, R., Catalani, C., Wimbush, J., & Israelski, D. (2013). Community health workers and mobile technology: A systematic review of the literature. PLOS ONE, 8(6), e65772. https://doi.org/10.1371/journal.pone.0065772",
        "Can digitally enabling community health and nutrition workers improve services delivery to pregnant women and mothers of infants? Quasi-experimental evidence from a national-scale nutrition programme in India. (2022). BMJ Global Health, 6(Suppl 5), e007298. https://doi.org/10.1136/bmjgh-2021-007298",
        "Coronel, C., & Morris, S. (2016). Database systems: Design, implementation, & management (12th ed.). Cengage Learning.",
        "Does digitally enabling frontline health workers improve coverage and quality of maternal and child health services? Findings from a mixed methods evaluation of TeCHO+ in Gujarat. (2022). Frontiers in Public Health, 10, 895304. https://doi.org/10.3389/fpubh.2022.895304",
        "Hamoy, G. L., Amoranto, A. J. P., Evangelista-Sanchez, A. M. A., Pajarillaga, E. D., Ongkeko, A. M., Jr., Sylim, P. G., Santos, A. D. F., Fabia, J. G., Nisperos, G. A., & Fernandez-Marcelo, P. H. (2016). Real-time regular routine reporting for health (R4Health): Lessons from the implementation of a large scale mobile health system for routine health services in the Philippines. Acta Medica Philippina, 50(4), 241-248. https://doi.org/10.47895/amp.v50i4.775",
        "International Organization for Standardization & International Electrotechnical Commission. (2011). Systems and software engineering—Systems and software Quality Requirements and Evaluation (SQuaRE)—System and software quality models (ISO/IEC 25010:2011). ISO. https://www.iso.org/standard/35733.html",
        "International Organization for Standardization. (2023). Systems and software engineering—Systems and software quality requirements and evaluation (SQuaRE)—Product quality model (ISO/IEC 25010:2023). ISO. https://committee.iso.org/standard/78176.html",
        "Laudon, K. C., & Laudon, J. P. (2020). Management information systems: Managing the digital firm (16th ed.). Pearson.",
        "Longley, P. A., Goodchild, M. F., Maguire, D. J., & Rhind, D. W. (2015). Geographic information science and systems (4th ed.). Wiley.",
        "Ongkeko, A. M., Jr., Fernandez, R. G., Sylim, P. G., Amoranto, A. J. P., Ronquillo-Sy, M.-I., Santos, A. D. F., Fabia, J. G., & Fernandez-Marcelo, P. H. (2016). Community Health Information and Tracking System (CHITS): Lessons from eight years implementation of a pioneer electronic medical record system in the Philippines. Acta Medica Philippina, 50(4), 230-240. https://doi.org/10.47895/amp.v50i4.769",
        "Philippine Statistics Authority. (2020). 2020 Census of Population and Housing. Philippine Statistics Authority.",
        "Pressman, R. S. (2010). Software engineering: A practitioner's approach (7th ed.). McGraw-Hill Education.",
        "Republic Act No. 7883. (1995). Barangay Health Workers' Benefits and Incentives Act of 1995. https://lawphil.net/statutes/repacts/ra1995/ra_7883_1995.html",
        "Republic Act No. 10173. (2012). Data Privacy Act of 2012. https://privacy.gov.ph/data-privacy-act-/",
        "Sandhu, R. S., Coyne, E. J., Feinstein, H. L., & Youman, C. E. (1996). Role-based access control models. Computer, 29(2), 38-47. https://doi.org/10.1109/2.485845",
        "World Health Organization. (2016). WHO recommendations on antenatal care for a positive pregnancy experience. World Health Organization.",
        "World Health Organization. (2018). WHO guideline on health policy and system support to optimize community health worker programmes. World Health Organization. https://www.who.int/publications/i/item/9789241550369",
        "World Health Organization. (2019). WHO guideline: Recommendations on digital interventions for health system strengthening. World Health Organization. https://www.who.int/publications/i/item/9789241550505",
        "World Health Organization. (2020). Immunization in practice: A practical guide for health staff (2015 update). World Health Organization.",
        "World Health Organization. (2025). Global strategy on digital health 2020-2027. World Health Organization. https://www.who.int/publications/i/item/9789240116870"
    ]

    for ref in references_list:
        add_reference(ref)
'''

def update_build_script():
    with open('Documentation/build_complete_simple_manuscript.py', 'r', encoding='utf-8') as f:
        content = f.read()

    # Find boundaries
    ch1_marker = '# CHAPTER I: INTRODUCTION'
    ch3_marker = '# CHAPTER III: METHODOLOGY'
    ref_marker = '# REFERENCES'
    save_marker = 'output_file = \'Documentation/BHWMS_Capstone_Manuscript_Chapters_1-3.docx\''

    idx1 = content.find(ch1_marker)
    idx3 = content.find(ch3_marker)
    idx_ref = content.find(ref_marker)
    idx_save = content.find(save_marker)

    if idx1 == -1 or idx3 == -1 or idx_ref == -1 or idx_save == -1:
        raise ValueError(f"Could not find all markers: {idx1}, {idx3}, {idx_ref}, {idx_save}")

    # Section before Chapter I
    prefix = content[:idx1 - 4] # back up a bit to preserve indentation/comment line
    # Chapter 3 section
    ch3_section = content[idx3 - 4:idx_ref - 4]
    # Suffix from save_marker
    suffix = content[idx_save:]

    new_content = prefix + ch1_code + '\n' + ch2_code + '\n' + ch3_section + ref_code + '\n    ' + suffix

    with open('Documentation/build_complete_simple_manuscript.py', 'w', encoding='utf-8') as f:
        f.write(new_content)
    print("Updated Documentation/build_complete_simple_manuscript.py successfully!")

if __name__ == '__main__':
    update_build_script()
