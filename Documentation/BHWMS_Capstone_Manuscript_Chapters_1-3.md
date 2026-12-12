# Chapter I
## INTRODUCTION

### *Background of the Study*

Primary healthcare at the community level requires organized information about households, residents, and health-related activities. Barangay Health Workers (BHWs) help connect families with available health services through community education, household visits, basic monitoring, and referrals. The World Health Organization (2018) recognizes the contribution of community health workers to accessible primary healthcare and emphasizes the importance of appropriate supervision, information, and support systems.

In Barangay Pasil, Municipality of New Lucena, Province of Iloilo, community health activities cover seven zones: Zone 1 (Sitio Turil), Zone 2 (Sitio Ubos), Zone 3 (Sitio Takas), Zone 4 (Sitio Bangga), Zone 5 (Sitio Kakugnan), Zone 6 (Sitio Kigyan), and Zone 7 (Sitio Kanyugan). BHWs assist in gathering household and resident information, documenting community health concerns, conducting home visits, and monitoring maternal and child health-related activities. The volume and distribution of these records make organized documentation important to barangay health station operations.

The existing manual procedures described for Barangay Pasil rely on notebooks, index cards, and paper-based records. These materials are vulnerable to misplacement and physical damage, while retrieving a resident’s previous information may require searching multiple records. Recording field visits and consolidating information for periodic reports also demand repeated manual work. In addition, the absence of a centralized resident-facing channel limits the organized submission of home visit requests and dissemination of health notices.

These concerns indicate a need for a system that connects household registration, resident health profiling, service requests, field visit records, and health station reporting. A centralized database can help reduce fragmented recordkeeping by organizing related information for authorized retrieval and updating (Coronel & Morris, 2016). A role-based approach is also necessary because barangay officials, BHWs, and residents require different levels of access to personal and health-related information.

To address these concerns, the researchers propose the Barangay Health Worker Management System (BHWMS), a responsive web-based application intended for Barangay Pasil. The proposed system will maintain household and resident health profiles, provide distinct user access roles, allow authenticated residents to view health notices and submit home visit requests, support the scheduling and tracking of field visits with location verification, maintain digitized maternal care and child immunization forms, and generate summary reports. The system will also undergo software quality evaluation based on the ISO 25010 standard.

The proposed system is intended to support record organization, coordination, and administrative monitoring rather than replace professional clinical judgment. In particular, location verification will assess the proximity of a reporting device to a recorded household location; it will not, by itself, establish that a healthcare service was completed. The project seeks to provide a practical information management tool aligned with the activities of barangay health workers and the needs of the community.

---

### *Objectives of the Study*

The main objective of the study is to develop and evaluate the Barangay Health Worker Management System (BHWMS) for Barangay Pasil, New Lucena.

Specifically, the study aims to:

1. design and develop a centralized database for household records and resident health profiles;
2. implement user accounts with distinct access roles for barangay officials, health workers, and residents;
3. provide an authenticated online portal for residents to view health notices and submit home visit requests;
4. establish a scheduling and tracking module for field visits with location verification;
5. create digitized health forms for maternal care and child immunization records;
6. generate automated summary reports for barangay health station operations; and
7. evaluate the software quality of the developed system based on the ISO 25010 standard.

---

### *Conceptual Framework of the Study*

The study adopts the Input–Process–Output (IPO) model to present the data entered into the proposed system, the operations performed using those data, and the intended project output. Figure 1 shows the conceptual framework of the Barangay Health Worker Management System.

![Figure 1. Conceptual Framework of the Study](figures/figure1_ipo.png)

<p align="left"><strong>Figure 1.</strong> <em>Conceptual Framework of the Study</em></p>

The input component consists of the information supplied by authorized users, including account details, household profiles, resident health information, home visit requests, field visit details, and maternal and child health records. These data are necessary for the system to perform the functions identified in the objectives.

The process component represents the functions of the proposed system. It includes recording and retrieving household and resident profiles, controlling access according to user roles, presenting health notices and receiving resident home visit requests, organizing and tracking field visits with location proximity checking, maintaining digitized health forms, and preparing summary reports from recorded information.

The output component is the Barangay Health Worker Management System (BHWMS), a proposed web-based information system for Barangay Pasil. Following development, the system will be evaluated using the ISO 25010 software quality model. The evaluation is a research activity and is therefore discussed separately from the operational IPO components.

---

### *Definition of Terms*

The following terms are defined conceptually and operationally to clarify their meanings and applications in the proposed study.

*Barangay Health Worker (BHW).* Community health workers are individuals who perform health-related functions within communities and support access to primary healthcare services (World Health Organization, 2018).  
In this study, Barangay Health Worker (BHW) refers to an authorized user who records household and resident information, documents field visits, and maintains relevant maternal and child health records.

*Centralized Database.* A database is an organized collection of related data designed to support efficient storage, management, and retrieval of information (Coronel & Morris, 2016).  
In this study, centralized database refers to the repository of household profiles, resident records, user accounts, service requests, field visit records, and other information maintained by BHWMS.

*Child Immunization Record.* Immunization records document vaccinations administered and support monitoring of immunization services (World Health Organization, 2020).  
In this study, child immunization record refers to the digital form used to record and retrieve immunization-related information of children registered in the system.

*Field Visit Tracking.* Tracking involves monitoring the status and progress of activities through recorded information within an information system (Laudon & Laudon, 2020).  
In this study, field visit tracking refers to the system function for organizing scheduled BHW visits and recording their status and related field information.

*Geolocation.* Geographic information systems use spatially referenced information, including geographic coordinates, to represent and analyze locations (Longley et al., 2015).  
In this study, geolocation refers to the coordinates associated with a registered household and those reported by a BHW’s device for assessing location proximity during a field visit.

*Household Profile.* A household is a person or group of persons occupying a housing unit under shared living arrangements for census purposes (Philippine Statistics Authority, 2020).  
In this study, household profile refers to the electronic record of a household in Barangay Pasil, including its identifying information, location, and associated residents.

*Maternal Care Record.* Maternal healthcare includes care and monitoring relating to pregnancy, childbirth, and the postnatal period (World Health Organization, 2016).  
In this study, maternal care record refers to the digitized form used by authorized users to record and retrieve maternal health monitoring information.

*Resident Health Portal.* A web-based information system enables authorized users to access information and services through a web browser (Laudon & Laudon, 2020).  
In this study, resident health portal refers to the authenticated interface through which registered residents can view health notices and submit home visit requests.

*Role-Based Access Control.* Role-based access control assigns system permissions according to defined user roles (Sandhu et al., 1996).  
In this study, role-based access control refers to the restriction of system functions according to the accounts of the Punong Barangay, Barangay Secretary, Barangay Health Worker, and Barangay Resident.

*Scheduling.* Scheduling involves arranging activities and allocating time or resources to planned tasks (Laudon & Laudon, 2020).  
In this study, scheduling refers to the system function intended to organize BHW field visits; the detailed handling of requests and visit schedules will be established during requirements validation.

*Service Request.* An information system can record requests for organizational services and support the monitoring of their processing (Laudon & Laudon, 2020).  
In this study, service request refers to a home visit request submitted by an authenticated resident through BHWMS.

*Summary Report.* Reports present organized information to support operational monitoring and managerial decision-making (Laudon & Laudon, 2020).  
In this study, summary report refers to an automatically generated compilation of information from recorded barangay health station activities.

---

### *Significance of the Study*

The proposed Barangay Health Worker Management System is expected to benefit the following:

*Punong Barangay and Barangay Council.* The system may provide organized information on recorded community health activities and household profiles to support administrative oversight and planning.

*Barangay Secretary.* The system may facilitate the organization of health worker assignments, resident requests, and field visit records for administrative coordination.

*Barangay Health Workers.* The system may simplify the recording and retrieval of household and resident profiles, the documentation of field visits, and the maintenance of maternal and child health information.

*Barangay Residents and Families.* The authenticated resident portal may provide a convenient means of viewing barangay health notices and submitting home visit requests.

*Barangay Health Station Personnel.* The system may assist in consolidating recorded health-related information and preparing summary reports for operational monitoring.

*Future Researchers.* The study may serve as a reference for future projects involving community health information management, resident portals, and field visit tracking.

---

### *Scope and Limitations of the Study*

This study focuses on the proposed development and evaluation of the Barangay Health Worker Management System (BHWMS), a web-based application intended to organize household and resident health information and support the documentation and coordination of barangay health-related activities. The project addresses the management of records, home visit requests, field visit information, maternal and child health forms, and health station summary reports.

The proposed system is intended for Barangay Pasil, Municipality of New Lucena, Province of Iloilo, covering its seven zones and sitios. Its users will include the Punong Barangay as system administrator, the Barangay Secretary, authorized Barangay Health Workers, and registered barangay residents. Each user group will access functions appropriate to its assigned role.

The system will include a centralized database for household records and resident health profiles; user accounts with distinct access roles; an authenticated resident portal for viewing health notices and submitting home visit requests; a field visit scheduling and tracking module with location verification; digitized maternal care and child immunization forms; and automated summary reports for barangay health station operations. The system will be evaluated based on the ISO 25010 standard. Detailed rules for the scheduling and handling of resident home visit requests will be finalized during requirements validation without changing the stated objectives.

The application will be accessed through a web browser on a compatible desktop computer, laptop, tablet, or smartphone. Authorized users will sign in using their registered accounts to access their respective system functions. Access to the server and location-related functions will depend on the availability of network connectivity, device capabilities, and the necessary permissions.

The proposed system will not provide clinical diagnosis, medical prescriptions, or automated treatment recommendations. It is designed for information management and documentation rather than direct clinical decision-making.

The system will not include a full hospital or rural health unit electronic medical record system, laboratory information management, pharmacy inventory management, or integration with external hospital and government health information systems. These functions fall outside the seven objectives of the project.

The resident portal will be limited to authenticated access to health notices and home visit requests. Independent resident selection of confirmed appointment slots, automated booking confirmation, and a comprehensive clinic appointment management service are not established features of the proposal.

Location verification will be limited to comparing reported device coordinates with a recorded household location. The result may be affected by GPS accuracy, device settings, and environmental conditions; proximity alone cannot prove that a health service was completed.

The project will not include automated SMS messaging, emergency dispatch, ambulance coordination, or a native mobile application distributed through an app store. The system will instead operate through a responsive web interface and its available in-system functions.

---

# Chapter II
## REVIEW OF RELATED LITERATURE AND STUDIES

This chapter presents literature and empirical studies that provide the legal, organizational, and technical foundations for the proposed Barangay Health Worker Management System (BHWMS) in Barangay Pasil, New Lucena, Iloilo.

---

### *Barangay Health Workers and Community-Based Primary Health Care*

The Barangay Health Workers’ Benefits and Incentives Act of 1995 (Republic Act No. 7883) recognizes accredited barangay health workers as community members who voluntarily provide primary health care services after appropriate training and accreditation. The law situates their contribution within a primary health care approach emphasizing community participation, health education, and access to essential services. This legal framework establishes that BHWs are not merely clerical personnel; they form part of the community-level mechanism for connecting residents with preventive and basic health services. Their responsibilities must therefore be supported by organized information, appropriate supervision, and dependable means of documenting activities.

The World Health Organization (2018) explains that community health worker programmes depend on clear responsibilities, supportive supervision, integration with the formal health system, and practical arrangements for collecting and using service information. Its guideline recommends that community health workers document routine services and use relevant health data, including information collected through mobile technologies, while avoiding unnecessary reporting burdens. This principle is particularly applicable to household visits, maternal monitoring, and childhood immunization follow-up, where workers must retrieve prior information and record subsequent encounters. A digital system should assist these responsibilities without transforming BHWs into independent diagnosticians or imposing excessive data-entry tasks.

For the proposed BHWMS, the foregoing principles support an information system focused on community profiling, household-based records, field activity documentation, and the coordination of resident requests. The system is intended to facilitate the administrative and monitoring functions of authorized barangay personnel. It does not replace clinical judgment, health professional supervision, or the established service responsibilities of the rural health unit. Its usefulness will depend on whether the encoded information is accurate, current, accessible to authorized users, and appropriate to the actual workflow of Barangay Pasil.

---

### *Digital Health Information Management and Continuity of Records*

The World Health Organization (2019) describes digital health interventions as tools that may strengthen the organization and delivery of health services when they are selected for a defined health-system need. Digital systems can support the recording and transmission of information, communication among workers, and monitoring of service delivery. Nevertheless, the guideline emphasizes that digital technology cannot compensate for weaknesses in health services by itself. Infrastructure, training, data governance, and workable operational procedures remain necessary. Accordingly, the introduction of a database should not be interpreted as automatic proof of improved health outcomes.

The World Health Organization’s Global Strategy on Digital Health 2020–2027 (2025) further emphasizes the coordination of organizational, human, financial, and technological resources. In the context of barangay-level administration, this means that a digital health information system should be designed around the people who maintain the records and the decisions those records are expected to support. Household and resident data have continuing value only when personnel can update them consistently and distinguish historical entries from current information. Information that is scattered among independent paper forms or unlinked digital files may be difficult to reconcile when a resident changes household, a follow-up visit is needed, or an official report must be prepared.

BHWMS will therefore organize the relationship among household profiles, individual residents, health observations, service requests, visit schedules, and visit records. A centralized arrangement is intended to reduce unnecessary repetition of demographic information and make prior entries retrievable within the permissions of each user role. This design does not imply that the proposed system will become a complete electronic medical record or a replacement for municipal and national health information systems. Rather, it will support the defined barangay-level administrative functions in the seven zones of Barangay Pasil.

---

### *Household Profiling and Relational Data Organization*

Household profiling requires a distinction between the physical household and the persons residing in it. A household may have relatively stable attributes such as an assigned zone, address, sanitation facilities, and recorded location, whereas an individual resident has demographic and health-related information that may change over time. When these two kinds of information are stored without a clear relationship, the same household details may be repeatedly encoded for every family member. Repetition increases the opportunity for inconsistent addresses, duplicated profiles, and incomplete updates.

Relational database design addresses these problems by representing different entities in related tables and linking records through identifiers. In the proposed system, the household record will be created before resident profiles are associated with it. The household head will be identified from among the registered members, rather than being treated as a separate household independent of its occupants. This sequence is consistent with the original objective of developing a centralized database for household records and resident health profiles. It also permits the BHW to distinguish the information needed to locate a household from the information required to monitor an individual resident.

Data integrity requires more than placing information in a relational database. The system should apply suitable validation, maintain consistent household and resident identifiers, and restrict editing privileges according to user responsibilities. Changes to resident information should not silently erase previous service records. The usefulness of the database will ultimately be assessed through accurate retrieval, coherent relationships among records, and the ability to produce the summary information required by barangay health personnel.

---

### *Role-Based Access Control and Protection of Health Information*

The Data Privacy Act of 2012 (Republic Act No. 10173) governs the processing of personal information in public and private information systems in the Philippines. Its principles of transparency, legitimate purpose, and proportionality require organizations to identify why information is collected, limit processing to lawful and declared purposes, and avoid collecting data that are unnecessary for those purposes. Health-related information receives particular protection because its unauthorized disclosure may affect the privacy and welfare of individuals. For a barangay health information system, privacy considerations must be reflected in the design of accounts, screens, reports, and data handling procedures rather than being treated only as a general statement in the manuscript.

Role-based access control provides a way to assign system functions according to responsibilities. BHWMS identifies four intended user groups: the Punong Barangay as administrator, the Barangay Secretary, Barangay Health Workers, and registered residents. These groups require different levels of access. Administrative personnel may need aggregate operational reports and user management functions, while health workers need access to authorized household and visit records relevant to their assignments. Residents require access to the notices and request functions of their own portal, without obtaining unrestricted access to the personal health information of other households.

The National Privacy Commission’s guidance under the Data Privacy Act reinforces the need for lawful processing, data minimization, accountability, and suitable safeguards. In practical terms, the proposed system should protect authentication credentials, validate user permissions on the server, and avoid displaying identifiable health information in public announcements or broadly accessible reports. The mere presence of a login screen does not establish privacy compliance. The design and subsequent evaluation must consider whether each user can perform authorized tasks while being prevented from viewing or changing records outside the assigned role.

---

### *Resident Portals, Health Notices, and Service Requests*

Community health communication depends on whether residents can obtain timely and understandable information about available services. Health notices may concern immunization activities, maternal care schedules, or barangay health announcements. A resident portal provides an additional means of distributing such information through a web browser. However, the availability of an online portal does not remove the need for conventional communication channels for households with limited connectivity, low digital literacy, or no suitable device.

The WHO (2019) guideline on digital interventions highlights that the feasibility and acceptability of digital tools depend on the setting in which they are introduced. For resident-facing services, this implies that requests should be simple to submit and sufficiently structured for barangay personnel to understand what assistance is being sought. Authentication may help associate a request with a registered resident, but it should not be interpreted as clinical verification of the information submitted. Similarly, a request received through a portal should not be represented as a confirmed medical appointment unless the actual scheduling and confirmation process has been established.

Under the stated objectives, BHWMS will provide an authenticated portal through which residents may view health notices and submit home visit requests. The system will support the administrative recording and tracking of those requests. The detailed sequence for selecting dates, confirming visits, and handling conflicting schedules will be specified in the system requirements after consultation with intended users. At the proposal stage, it is sufficient to establish that the portal will facilitate communication and request submission without assuming a finalized appointment-booking mechanism.

---

### *Field Visit Scheduling, Activity Documentation, and Location Information*

Field visits are an important means of bringing community health services to households that may require follow-up. A scheduling module can help health workers and coordinators organize planned visits, identify assigned households, and review activities that remain pending. A visit log, in turn, can record when a visit was entered into the system and what observations or actions were documented. The scheduling record and the completed activity record serve different purposes: one concerns an intended activity, while the other records information submitted after an encounter.

Geolocation may supplement field documentation by recording the coordinates reported by a device when a worker submits a visit entry. Geographic distance can be calculated between the reported device location and a stored household location, for example by applying a great-circle distance calculation. Such a calculation provides an estimate of proximity; it does not independently prove that a health worker met the intended resident, delivered the required service, or completed all clinical and administrative tasks. Browser permission settings, location accuracy, inaccurate household coordinates, and deliberate manipulation may affect the result.

The proposed BHWMS will include scheduling and tracking of field visits with location verification, as specified in its objectives. Location information should therefore be described as supporting proximity checking and review of field entries, not as an infallible certification of service completion. Visit records will remain dependent on proper data entry and the barangay’s established supervision procedures. This distinction will help ensure that the technical capability is presented accurately in the system design and evaluation.

---

### *Maternal Care, Childhood Immunization, and Digitized Health Forms*

Maternal and child health monitoring requires the continuing documentation of services and follow-up needs. Paper-based records may contain repeated demographic information, dates of contact, and observations recorded by different personnel. When these records are separated or difficult to retrieve, a health worker may need additional time to establish what information has already been recorded. Digitized forms can organize entries in a consistent format and allow authorized personnel to review the history associated with a resident or household.

The WHO (2018) guideline identifies routine data collection and use as an element of community health worker programmes, while the WHO (2019) digital health guideline addresses the potential of digital systems to assist service coordination and health worker activities. These sources support the use of structured records, but they do not imply that an application can determine immunization eligibility, diagnose pregnancy complications, or replace the decisions of licensed health professionals. Appropriate record design must therefore separate documented information from clinical interpretation.

For BHWMS, digitized maternal care and child immunization forms will be included as record-keeping modules. Their primary function will be to help authorized workers encode, retrieve, and organize the relevant information used in barangay health monitoring. The exact data fields should correspond to the forms and procedures accepted by the local health service. The proposed project will not independently prescribe treatment or create a separate clinical decision-making system.

---

### *Automated Summary Reporting and Administrative Monitoring*

Summary reports translate individual records into information that may support routine monitoring and administrative planning. Examples include counts of profiled households, residents recorded in designated categories, scheduled and documented field visits, and the status of submitted service requests. In a manual environment, compiling such information may require repeatedly counting entries across different registers. A digital system can aggregate records according to defined criteria, provided that the source data are accurate and the report rules are clear.

WHO (2018) emphasizes that routine information collected by community health workers should be useful for service improvement and feedback. Likewise, WHO (2019) recognizes digital reporting as a potentially valuable component of health system strengthening. Reports should therefore be designed around actual information needs rather than the availability of charts alone. A dashboard displaying incorrect or outdated entries may mislead administrators more efficiently than a paper report. Reporting functions must preserve the distinction between recorded activity, planned activity, and verified outcomes.

The proposed BHWMS will generate automated summary reports for barangay health station operations. This function will draw from the centralized household, resident, visit, and request records identified in the project objectives. Reports will be intended for authorized barangay personnel and should present aggregate information wherever individual identifiers are not required. Their accuracy will depend on validation of source entries and correct implementation of counting and filtering rules.

---

### *Software Quality Evaluation under ISO/IEC 25010*

ISO/IEC 25010 provides a structured model for specifying and evaluating software product quality. The 2011 edition identifies eight product quality characteristics, whereas ISO/IEC 25010:2023 identifies nine. Because the original BHWMS manuscript uses the eight-characteristic model, the proposal must consistently state the edition selected for evaluation. Using terminology from both editions without explanation may produce an inconsistent instrument and interpretation of results.

For a community health information system, functional suitability concerns whether the implemented functions satisfy defined requirements. Performance efficiency concerns system responsiveness and resource use; compatibility addresses operation with other environments or systems where relevant; usability concerns the ease with which intended users can complete tasks; reliability concerns dependable operation; security concerns protection against unauthorized access and modification; maintainability concerns the ease of correcting and improving the application; and portability concerns its ability to operate in specified environments. These are quality characteristics, not guaranteed outcomes of development.

The BHWMS proposal will evaluate the developed system using the ISO/IEC 25010 standard identified in its objectives. For consistency with the original manuscript’s eight-characteristic framework, the 2011 edition may be used explicitly, provided that the final instrument and Chapter III methodology follow that edition. Questionnaire responses can assess perceptions of software quality, but claims about technical security, performance, or functional correctness should also be supported by appropriate system tests. Evaluation results must be presented only after data have been collected and analyzed.

---

### *Related Studies*

#### *Community Health Information and Tracking System (CHITS) in the Philippines*

Ongkeko et al. (2016) examined the development and sustained implementation of the Community Health Information and Tracking System (CHITS), a pioneering electronic medical record system in the Philippines. The researchers employed a case study approach to describe the system’s development and eight years of implementation from 2004 to 2012. They used the human, organization, and technology fit perspective to examine factors that supported or constrained adoption. The study is particularly relevant because it addresses a health information system used in Philippine primary care settings rather than a general-purpose administrative application.

The researchers reported benefits attributed to CHITS, including improved data quality, streamlined records management, greater efficiency, and improved morale among government health workers. They also identified continuing difficulties involving technical sustainability, changing user requirements, information exchange standards, electricity, and connectivity. These findings show that local ownership and participation are important to the continued use of a health information system. They also caution against treating installation as the final measure of success.

The proposed BHWMS shares CHITS’ emphasis on organizing community health records and supporting routine information needs. Its narrower barangay-level design will additionally emphasize household-first profiling, resident requests, BHW assignments, and documented field visits. The CHITS study does not establish that the exact combination of these functions is absent from all other systems; instead, it provides evidence that the quality of implementation depends on alignment with the needs of frontline users and the sustainability of local operations.

#### *Real-time Regular Routine Reporting for Health (R4Health)*

Hamoy et al. (2016) investigated the implementation of Real-time Regular Routine Reporting for Health (R4Health), a mobile health reporting initiative introduced in 246 isolated and disadvantaged municipalities in the Philippines. The system was designed to collect information on routine services at rural health facilities, aggregate the data, and display reports for programme managers. The researchers gathered information through surveys, focus group discussions, participant observation, and project document review. Quantitative information was summarized descriptively, while qualitative material was analyzed for recurring themes.

During a nine-month observation period, the researchers reported 515,855 submitted reports corresponding to 48,856 patient transactions. They concluded that the system demonstrated the viability of mobile reporting as an alternative to some paper-based practices. At the same time, they identified overlaps with existing government reporting requirements, which could create duplicate work rather than reduce it. Their findings underscore the importance of ensuring that a new reporting application fits existing workflows and does not require health workers to encode the same information repeatedly across multiple systems.

R4Health is relevant to the BHWMS objective of generating automated summary reports. It provides a Philippine implementation example showing both the potential and operational challenges of electronic reporting. However, R4Health primarily concerns routine reporting across facilities, whereas BHWMS will focus on household and resident records, requests, visit scheduling, and community-level monitoring in Barangay Pasil. The proposed system should therefore keep reporting requirements proportionate to the barangay’s actual data collection responsibilities.

#### *Electronic Medical Record Adoption in Rural Health Facilities in Western Visayas*

Acacio-Claro et al. (2024) investigated the use of electronic medical records in six rural primary health facilities in Western Visayas before and during the COVID-19 pandemic. Their study analyzed more than 270,000 electronic medical record usage-log entries. The researchers examined the amount of time users interacted with the system during work hours and compared patterns of feature use. This approach is significant because it evaluates actual usage behavior rather than relying exclusively on user satisfaction questionnaires.

The findings showed substantial variation in the duration and depth of electronic medical record use across the participating rural health units. Some users demonstrated broader adoption of system features, while others relied primarily on basic functions. The researchers also observed changes in feature use during the pandemic, indicating that external service conditions may influence how health personnel interact with a digital system. They concluded that adoption can progress differently among users and recommended further investigation of factors affecting sustained and complete use.

This study is directly relevant to BHWMS because it concerns rural health facilities in the same Philippine region as Barangay Pasil. It supports the need for understandable interfaces, practical training, and evaluation of whether users can perform intended tasks. Its results do not demonstrate that BHWMS will achieve the same usage patterns, nor do they evaluate the particular features proposed for Barangay Pasil. They instead provide an empirical basis for considering user adoption and feature utilization during the development and evaluation of a localized system.

#### *Community Health Workers and Mobile Technology: A Systematic Review*

Braun et al. (2013) conducted a systematic review of research on community health workers using mobile technology for health service delivery. The review included 25 full-text studies and examined how mobile tools were used, what kinds of health services they supported, and what organizational outcomes were reported. The authors found applications in maternal and child health, HIV-related services, reproductive health, and other community health activities. Common uses included field data collection, alerts, reminders, health education, and communication among workers.

The review identified evidence suggesting that mobile tools can support service efficiency, quality, and programme monitoring. However, the included studies varied in methods, scale, and outcome measurement, and many represented small-scale or preliminary implementations. Consequently, the results support the practical potential of mobile technology but do not establish uniform improvements in clinical outcomes across settings. The importance of this review lies in its examination of real community health worker activities rather than technology features considered in isolation.

For BHWMS, the review provides empirical support for making household records and visit-related information accessible through a mobile-friendly interface. It also reinforces the relevance of reminders, reporting, and field documentation. Because BHWMS is proposed as a responsive web application rather than a native mobile application, the review should be treated as evidence concerning the functions and work practices that digital tools may support, not as proof that the proposed web implementation will be equally effective.

#### *Feasibility and Effectiveness of Mobile Health Tools for Frontline Workers*

Agarwal et al. (2015) systematically reviewed the feasibility and effectiveness of mobile health strategies used by frontline health workers in developing countries. Their review covered 42 studies identified through searches of major research databases. The authors organized the findings around the feasibility of mobile tool use, training needs, and evidence of effectiveness. Five prominent application areas emerged: data collection and reporting, worker training and decision support, emergency referrals, work planning through alerts and reminders, and supervision and communication.

The review found that frontline workers could use mobile tools after appropriate training and that digital data collection was associated in several studies with more prompt reporting, fewer errors, and improved completeness. Nevertheless, the authors emphasized that evidence for many health outcomes remained descriptive or inconclusive. The results therefore distinguish improvements in information handling from demonstrated improvements in health status. This distinction is important when assessing systems designed primarily for record management and service coordination.

The proposed BHWMS is closely related to the data collection, work planning, and reporting functions discussed in the review. Its intended use by barangay health workers makes interface simplicity and training especially relevant. The study also indicates that software quality evaluation should not be interpreted as direct evidence of better maternal or child health outcomes. BHWMS will instead be assessed according to its defined software functions and quality characteristics, while broader health effects would require separate research.

#### *Technology Enabled Community Health Operations (TeCHO+) in Gujarat*

A mixed-methods evaluation of Technology Enabled Community Health Operations (TeCHO+) in Gujarat, India (2022) examined a mobile and web-based application used by frontline health workers for maternal and child health services. The platform supported real-time data entry, automated work planning, and alerts related to high-risk cases. The evaluation investigated changes in service coverage, reporting quality, and documentation time following the introduction of the system. Its setting provides a useful example of how a digital platform can be integrated into a large community health programme.

The study is relevant because it considers not only whether the software contains specific functions but also how its introduction changes frontline documentation and work organization. Automated work planning and data entry are related to the BHWMS objectives involving field visit scheduling, digitized maternal and child health forms, and summary reporting. At the same time, the programme was implemented at a substantially larger scale and within a different national health system, so its findings cannot be transferred directly to a single Philippine barangay.

The proposed BHWMS will not include the TeCHO+ programme’s clinical decision-support functions unless separately specified and authorized. Its contribution will be more limited: organizing local records, documenting visits, providing a channel for resident requests, and assisting with administrative summaries. This comparison illustrates the importance of distinguishing features that are useful for operational coordination from advanced clinical functions that are outside the proposal’s objectives.

#### *Digitally Enabled Community Health and Nutrition Workers in India*

A quasi-experimental evaluation published in 2022 examined a mobile data capture and job-aid application for community health and nutrition workers in Bihar and Madhya Pradesh, India. The researchers used pair-matched comparisons and repeated cross-sectional surveys to assess the timeliness of home visits and the provision of counselling to pregnant women and mothers of infants. This research design went beyond describing software development by comparing service delivery measures across intervention and comparison settings.

The evaluation reported improvements in some activities directly controlled by frontline workers, including aspects of home visits and counselling, while noting that the effects differed by location and baseline service conditions. Importantly, the study did not find that all improvements in worker activities translated into corresponding improvements in household feeding practices. The findings demonstrate that a digital job aid can support certain operational tasks while remaining insufficient to address wider behavioral or health-system challenges on its own.

This study is relevant to the BHWMS scheduling and visit tracking objective because it examines home visit timeliness as an observable service activity. However, the proposed BHWMS is not designed to reproduce the intervention, and its quality evaluation will not establish changes in maternal or child health outcomes. The study instead provides a basis for treating timely documentation and organized work planning as plausible operational benefits that must be tested rather than presumed.

---

### *Comparison of Related Systems and Studies*

Table 1 summarizes the focus of the reviewed implementations and the planned functions of BHWMS. The table distinguishes explicitly reported functions from those not established in the available study descriptions. A blank classification does not mean that a system necessarily lacks the function.

<p align="left"><strong>Table 1.</strong> <em>System Comparison of Related Systems with the Proposed System</em></p>

| Features | CHITS (2016) | R4Health (2016) | Western Visayas EMR (2024) | TeCHO+ (2022) | Proposed BHWMS |
| :--- | :---: | :---: | :---: | :---: | :---: |
| 1. Centralized household records and resident health profiles | ✗ | ✗ | ✗ | ✗ | **✓** |
| 2. User accounts with distinct access roles for barangay officials, health workers, and residents | ✗ | ✗ | ✗ | ✗ | **✓** |
| 3. Resident portal for viewing health notices and submitting home visit requests | ✗ | ✗ | ✗ | ✗ | **✓** |
| 4. Field visit scheduling and tracking with location verification | ✗ | ✗ | ✗ | ✗ | **✓** |
| 5. Digitized maternal care and child immunization records | ✓ | ✗ | ✗ | ✓ | **✓** |
| 6. Automated summary reports for health operations | ✓ | ✓ | ✓ | ✓ | **✓** |

*Note.* ✓ = Explicitly reported or implemented; ✗ = Not established or outside the primary focus of the system.

---

### *Synthesis*

The related literature establishes that the management of community health information involves organizational responsibilities, lawful handling of personal data, structured records, and usable tools for frontline workers. Republic Act No. 7883 and WHO guidance emphasize the role of community health workers in primary care and the importance of documenting services without creating unnecessary reporting burdens. Digital health guidelines further establish that technology must be aligned with actual service processes and supported by training, supervision, and data governance. These principles provide the conceptual basis for a barangay-level system that links households, residents, field activities, service requests, and administrative reporting.

The related studies provide empirical evidence concerning the implementation and use of health information technologies. Philippine studies of CHITS and R4Health document both the value of electronic records and reporting and the challenges of sustainability, duplication, and integration. The Western Visayas electronic medical record study demonstrates that use of digital features varies among rural health personnel, reinforcing the need for user-oriented design and practical evaluation. International reviews and programme evaluations further suggest that mobile-supported data collection and work planning can improve selected operational activities, although broader health outcomes are not guaranteed.

Taken together, these sources support the proposed BHWMS as a localized response to the record-keeping and coordination requirements identified in Barangay Pasil. The proposed project will integrate household and resident profiling, role-based access, resident notices and home visit requests, field visit scheduling with location checking, maternal and child health forms, and summary reporting. Its contribution will be evaluated against these defined objectives rather than through unsupported claims of uniqueness or clinical effectiveness. The literature and studies also indicate the need to keep location verification claims appropriately limited, protect sensitive records, and ensure that any scheduling procedure reflects the actual decisions of barangay personnel.

---

# Chapter III
## METHODOLOGY

### *Project Description*

The Barangay Health Worker Management System (BHWMS) was developed to assist Barangay Health Workers, officials, and residents of Barangay Pasil, Municipality of New Lucena, Province of Iloilo in managing community healthcare records, monitoring field visits, and coordinating health services.

The system is organized around four distinct user roles:
1. **Punong Barangay (Administrator):** Configures barangay settings, manages user accounts and security permissions, monitors barangay-wide healthcare operations, reviews consolidated reports, and participates in system evaluation.
2. **Barangay Secretary:** Manages BHW zone and sitio assignments, reviews incoming resident visit requests, dispatches and schedules home visits, and monitors interactive GIS map markers.
3. **Barangay Health Worker (BHW):** Operates within an assigned zone/sitio, registers households with GPS coordinates and sanitation facilities, profiles residents under each household (PWD, Senior Citizen, Pregnant, Immunization status), designates the household head, conducts scheduled home visits, captures GPS location to verify proximity via Haversine calculation, records patient vital signs, and maintains maternal and child health forms.
4. **Barangay Resident:** Creates an authenticated user account, accesses the Resident Health Portal, updates personal household geolocation, views official barangay health announcements and clinic schedules, submits requests for BHW home visits or services, and monitors request status in real time.

The software is implemented using native PHP 8.x, MySQL/MariaDB, Apache HTTP Server, Bootstrap 5.3, and Leaflet JS mapping. It is deployable on local health center networks (LAN) or standard cloud hosting environments.

---

### *Project Development Process*

The researchers employed the Prototyping Model under the Software Development Life Cycle (SDLC) framework. The prototyping approach allows rapid iteration through successive versions based on direct user feedback, ensuring that the final software precisely aligns with the operational workflows of barangay health workers and residents.

Figure 2 illustrates the Prototyping Model phases utilized in developing the BHWMS.

![Figure 2. Prototyping Model SDLC Diagram](figures/figure2_sdlc.png)

<p align="left"><strong>Figure 2.</strong> <em>Prototyping Model SDLC Diagram</em></p>

#### *1. Requirements Gathering*
The researchers conducted comprehensive fieldwork in Barangay Pasil, New Lucena, interviewing the Punong Barangay, the Barangay Secretary, the Rural Health Midwife, and active BHWs. The manual documentation artifacts—such as family health survey folders, maternal client lists, child immunization record cards, and daily home visit logbooks—were thoroughly audited to identify bottlenecks, duplicate data entry, and tracking difficulties.

#### *2. Quick Design*
System interface mockups and workflow wireframes were drafted for the unified login gateway, resident portal, household registration screens, resident profiling forms, visit schedules, and the interactive map. The relational database schema was designed with structured tables, foreign keys, and indexes for users, households, residents, zone assignments, visit schedules, visit logs, service requests, settings, and ISO evaluations.

#### *3. Prototype Development*
A working prototype of the BHWMS was constructed using native PHP and MySQL. Core modules were implemented, including user authentication, household encoding, resident listing, BHW zone assignments, and basic visit scheduling. This functional prototype allowed users to interact directly with early software screens.

#### *4. User Evaluation*
The initial prototype was presented in an interactive demonstration to the Punong Barangay, Barangay Secretary, and BHWs of Barangay Pasil. Users evaluated interface legibility, ease of input on mobile devices, and navigation flow. Health workers recommended decoupling household head entry from household creation, introducing an authenticated portal for residents to submit visit requests, and providing visual map pins for completed visits.

#### *5. Prototype Refinement*
In response to user feedback, the software underwent targeted refinements:
- A unified single login gateway with automatic role detection was developed at `login.php`.
- The household workflow was structured to register the household record first (with GPS and sanitation), followed by member profiling where the household head is designated.
- The Resident Health Portal was enhanced to restrict home visit requests to authenticated residents, auto-linking their registered household and geolocation.
- HTML5 Geolocation capture and mathematical Haversine proximity verification ($\le 100\text{ meters}$) were integrated into field visit logging.
- Digitized maternal care and infant immunization trackers were refined to match DOH Target Client List formats.

#### *6. System Testing*
Systematic testing was conducted across all 69 PHP modules. Tests included syntax validation, database referential integrity checks, role-based access control tests, Haversine distance calculation verification, and cross-browser responsiveness tests on mobile, tablet, and desktop viewports. Automated monthly report generation was verified to ensure zero calculation discrepancies.

#### *7. Deployment and Maintenance*
The validated software was deployed at the Barangay Health Station of Barangay Pasil. Operational training was conducted for health workers and officials. Post-deployment, the system was formally evaluated using the ISO 25010 software quality standard by both IT experts and domain users.

---

### *UML Diagrams*

Unified Modeling Language (UML) diagrams were developed to model the architecture, behavioral interactions, and data structures of the BHWMS. To provide precise operational clarity, each behavioral diagram (use case, activity, and sequence) is constructed per individual user role, featuring exactly one actor per diagram.

#### *Use Case Diagrams*

Use case diagrams illustrate the functional capabilities and boundary interactions available to each specific user role.

##### *1. Punong Barangay (Administrator) Role*
Figure 3a depicts the use case diagram for the Punong Barangay as the primary system administrator.

![Figure 3a. Use Case Diagram - Punong Barangay (Administrator)](figures/figure3a_usecase_admin.png)

<p align="left"><strong>Figure 3a.</strong> <em>Use Case Diagram - Punong Barangay (Administrator)</em></p>

As illustrated in Figure 3a, the Administrator can log in to the system, manage user accounts, configure system settings, view the geographic location map, generate summary reports, and evaluate system quality based on ISO 25010 standards.

##### *2. Barangay Secretary Role*
Figure 3b illustrates the use case diagram for the Barangay Secretary.

![Figure 3b. Use Case Diagram - Barangay Secretary](figures/figure3b_usecase_secretary.png)

<p align="left"><strong>Figure 3b.</strong> <em>Use Case Diagram - Barangay Secretary</em></p>

As shown in Figure 3b, the Barangay Secretary can log in to the system, assign health workers to specific zones, review incoming resident service requests, schedule home visits, inspect the operational map, and generate monthly operational reports.

##### *3. Barangay Health Worker (BHW) Role*
Figure 3c illustrates the use case diagram for the Barangay Health Worker.

![Figure 3c. Use Case Diagram - Barangay Health Worker](figures/figure3c_usecase_bhw.png)

<p align="left"><strong>Figure 3c.</strong> <em>Use Case Diagram - Barangay Health Worker</em></p>

As shown in Figure 3c, the BHW can log in to the system, view assigned zone and sitio tasks, register household records, profile resident members, designate the household head, conduct field visits with location verification, record vital signs and notes, and manage maternal and child records.

##### *4. Barangay Resident Role*
Figure 3d shows the use case diagram for the Barangay Resident.

![Figure 3d. Use Case Diagram - Barangay Resident](figures/figure3d_usecase_resident.png)

<p align="left"><strong>Figure 3d.</strong> <em>Use Case Diagram - Barangay Resident</em></p>

As shown in Figure 3d, registered residents can create an account, log in to their personal portal, view official barangay health notices, update their household location coordinates, submit health service requests, and track service request progress in real time.

---

#### *Activity Diagrams*

Activity diagrams illustrate the workflow and control logic executed by each user role, using fork and join nodes to organize available actions.

##### *1. Punong Barangay (Administrator) Activity Diagram*
Figure 4a illustrates the administrative workflow starting from login.

![Figure 4a. Activity Diagram - Administrator](figures/figure4a_activity_admin.png)

<p align="left"><strong>Figure 4a.</strong> <em>Activity Diagram - Administrator</em></p>

Figure 4a shows the administrative sequence:
1. The administrator logs in by entering their username and password. If the account is valid, the dashboard opens; otherwise, the user is prompted to retry.
2. A fork node branches into two parallel tracks of activities:
   - *User Management Track:* Manage user accounts (add, edit, deactivate), set user roles, reset passwords, and view system activity and security logs.
   - *Settings & Reports Track:* Manage barangay settings and location, backup and restore system data, and view summary reports and health statistics.
3. A join node merges the parallel tracks. Changes are saved to the database, and the administrator logs out.

##### *2. Barangay Secretary Activity Diagram*
Figure 4b presents the operational activity workflow for the Barangay Secretary starting from login.

![Figure 4b. Activity Diagram - Barangay Secretary](figures/figure4b_activity_secretary.png)

<p align="left"><strong>Figure 4b.</strong> <em>Activity Diagram - Barangay Secretary</em></p>

Figure 4b outlines the secretary workflow:
1. The secretary logs in by entering their username and password. If verified, the dashboard and map open.
2. A fork node organizes secretary responsibilities into two tracks:
   - *Workers & Service Requests Track:* Assign health workers to assigned areas, review pending resident service requests, and schedule and assign home visits.
   - *Records & Services Track:* Review household and resident records, post and manage health service announcements, and generate and print monthly reports.
3. A join node merges the tracks. Operational updates are saved to the database, and the secretary logs out.

##### *3. Barangay Health Worker (BHW) Activity Diagram*
Figure 4c presents the field profiling and visitation workflow for the Barangay Health Worker starting from login.

![Figure 4c. Activity Diagram - Barangay Health Worker](figures/figure4c_activity_bhw.png)

<p align="left"><strong>Figure 4c.</strong> <em>Activity Diagram - Barangay Health Worker</em></p>

Figure 4c outlines the health worker workflow:
1. The health worker logs in and accesses their dashboard and visit schedule.
2. A fork node divides the field operations into two tracks:
   - *Household & Resident Registration Track:* Register households and location, profile residents (identifying seniors, PWDs, and pregnant women), and assign the household head.
   - *Home Visits & Health Care Track:* Conduct home visits, check location, record patient vital signs (blood pressure, temperature, pulse), and record maternal and child health data.
3. A join node combines the completed tasks. The health records are saved to the database, and the health worker logs out.

##### *4. Barangay Resident Activity Diagram*
Figure 4d illustrates the resident portal activity workflow starting from login.

![Figure 4d. Activity Diagram - Resident](figures/figure4d_activity_resident.png)

<p align="left"><strong>Figure 4d.</strong> <em>Activity Diagram - Resident</em></p>

Figure 4d traces the resident workflow:
1. The resident opens the health portal. If already logged in, the dashboard opens; if not, the resident logs in or registers an account.
2. A fork node organizes resident features into two tracks:
   - *Announcements & Profile Track:* View barangay health announcements, view personal and household profiles, and check family member information.
   - *Service Requests & Health Track:* Fill out health service request forms, submit service requests to the health center, track request status, and view past health vitals history.
3. A join node merges the activities, user session activity is updated, and the resident logs out.

---

#### *Class Diagram*

Figure 5 shows the class diagram representing the relational database structure of the BHWMS.

![Figure 5. Class Diagram of the BHWMS](figures/figure5_class.png)

<p align="left"><strong>Figure 5.</strong> <em>Class Diagram of the BHWMS</em></p>

As shown in Figure 5, the core classes reflect the modular database entities:
- **`User`**: Encapsulates user accounts, credentials, contact details, and system roles.
- **`Household`**: Stores household identification, area designation, sanitation facilities, and location coordinates.
- **`Resident`**: Linked to `Household` via `household_id`, storing member demographics, household head designation (`is_head`), and health status flags.
- **`ServiceRequest`**: Encapsulates resident-initiated visit requests, service category, preferred date, notes, and status.
- **`BhwAssignment`**: Maps health workers to specific areas and sitios.
- **`VisitSchedule`**: Manages visit dates, assigned workers, target residents, and status.
- **`VisitLog`**: Records completed field visits, captured coordinates, vital signs, and worker observations.
- **`BarangaySetting`**: Stores barangay information, center coordinates, and community announcements.

---

#### *Sequence Diagrams*

Sequence diagrams illustrate the step-by-step interactions between the actor, user interface, controller, and database, starting from login.

##### *1. Punong Barangay (Administrator) Sequence Diagram*
Figure 6a shows the sequence diagram for the Administrator.

![Figure 6a. Sequence Diagram - Administrator](figures/figure6a_sequence_admin.png)

<p align="left"><strong>Figure 6a.</strong> <em>Sequence Diagram - Administrator</em></p>

Figure 6a illustrates the administrative sequence:
1. The administrator logs in with their username and password; the controller verifies credentials with the database and displays the dashboard.
2. The administrator opens user management, enters new user information, and saves the record to the database.
3. The administrator updates barangay settings and location coordinates, which are saved in the database.
4. The administrator requests a system backup, prompting the controller to export data and display a success message.

##### *2. Barangay Secretary Sequence Diagram*
Figure 6b shows the sequence diagram for the Barangay Secretary.

![Figure 6b. Sequence Diagram - Barangay Secretary](figures/figure6b_sequence_secretary.png)

<p align="left"><strong>Figure 6b.</strong> <em>Sequence Diagram - Barangay Secretary</em></p>

Figure 6b traces the secretary workflow:
1. The secretary logs in with their credentials and accesses the dashboard.
2. The secretary assigns a health worker to an area, and the assignment is saved in the database.
3. The secretary views pending requests, which the controller retrieves from the database.
4. The secretary schedules a home visit, updates the request status, and saves the schedule in the database.

##### *3. Barangay Health Worker (BHW) Sequence Diagram*
Figure 6c shows the sequence diagram for the Barangay Health Worker.

![Figure 6c. Sequence Diagram - Barangay Health Worker](figures/figure6c_sequence_bhw.png)

<p align="left"><strong>Figure 6c.</strong> <em>Sequence Diagram - Barangay Health Worker</em></p>

Figure 6c details the field health worker interactions:
1. The health worker logs in and loads their visit schedule from the database.
2. The worker registers household information and resident profiles (including the household head), which are saved in the database.
3. During a home visit, the worker records vital signs and location; the system checks location and saves the visit record in the database.
4. The worker updates health records, and a confirmation notice is displayed.

##### *4. Barangay Resident Sequence Diagram*
Figure 6d shows the sequence diagram for the Resident.

![Figure 6d. Sequence Diagram - Resident](figures/figure6d_sequence_resident.png)

<p align="left"><strong>Figure 6d.</strong> <em>Sequence Diagram - Resident</em></p>

Figure 6d illustrates resident interactions:
1. The resident logs in and accesses the resident dashboard.
2. The resident views health announcements and household profile data retrieved from the database.
3. The resident submits a service request; the controller saves the request to the database and returns a tracking ticket number.
4. The resident checks request status and reviews past vital signs history.

---

#### *System Architecture*

Figure 7 illustrates the physical and logical three-tier system architecture of the BHWMS.

![Figure 7. System Architecture Diagram of the BHWMS](figures/figure7_architecture.png)

<p align="left"><strong>Figure 7.</strong> <em>System Architecture Diagram of the BHWMS</em></p>

Figure 7 shows the simplified three-tier architecture:
1. **Client Tier:** Represents the presentation devices utilized by users, including desktop computers at the barangay hall, laptops at the health station, and mobile phones used by health workers and residents.
2. **Application Tier:** Represents the web server executing core business logic, handling authentication, role-based access routing, household and resident data management, location verification, and report generation.
3. **Data Tier:** Represents the database server providing persistent, structured storage for user accounts, household records, resident profiles, visit schedules, and field logs.

---

### *Requirement Analysis*

Table 2 presents the minimum and recommended hardware specifications for running the system.

**Table 2**  
*Hardware Specification*

| Hardware Component | Minimum Specification | Recommended Specification |
| :--- | :--- | :--- |
| Processor (CPU) | Standard dual-core processor (Intel/AMD 2.0 GHz) | Quad-core processor (Intel Core i5 / AMD Ryzen 5 or higher) |
| Memory (RAM) | 4 GB RAM | 8 GB RAM or higher (for server host) |
| Storage | 64 GB storage (at least 5 GB free disk space) | 256 GB SSD storage |
| Display Resolution | 1366 x 768 (Desktop) or 360 x 640 (Mobile) | 1920 x 1080 (Full HD) |
| Network Interface | Wi-Fi 802.11 b/g/n or 100 Mbps Ethernet | Gigabit Ethernet / High-Speed Wi-Fi |
| Client Devices | Desktop PC, Laptop, Android Tablet, Smartphone | Modern GPS-enabled smartphone or tablet |

Table 3 shows the software environment specifications.

**Table 3**  
*Software Specification*

| Software Component | Specification |
| :--- | :--- |
| Operating System | Microsoft Windows 10/11, Linux (Ubuntu/Debian), or macOS |
| Web Server | Apache HTTP Server 2.4+ (configured via XAMPP or standard web host) |
| Programming Language | PHP 8.1 / 8.2 (Native PHP without heavy external frameworks) |
| Database Management System | MySQL 5.7+ / MariaDB 10.4+ |
| Front-End Libraries | HTML5, CSS3, JavaScript (ES6+), Bootstrap 5.3, Leaflet JS |
| Web Browser | Google Chrome, Microsoft Edge, Mozilla Firefox, or Safari |

---

### *System Evaluation*

The software quality of the BHWMS was evaluated using an evaluation instrument grounded in the ISO/IEC 25010 Software Quality Standard. Ten (10) purposively selected respondents assessed the system using a five-point Likert scale.

Table 4 displays the evaluation scale and verbal interpretations.

**Table 4**  
*Five-Point Likert Scale*

| Rating | Range of Means | Verbal Interpretation |
| :---: | :---: | :--- |
| 5 | 4.21 - 5.00 | Excellent (Strongly Agree) |
| 4 | 3.41 - 4.20 | Very Good (Agree) |
| 3 | 2.61 - 3.40 | Good (Neutral) |
| 2 | 1.81 - 2.60 | Poor (Disagree) |
| 1 | 1.00 - 1.80 | Very Poor (Strongly Disagree) |

---

### *Data Gathering Instrument*

The evaluation instrument consisted of 24 structured evaluation criteria covering the eight ISO 25010 quality characteristics: functional suitability, performance efficiency, compatibility, usability, reliability, security, maintainability, and portability (three items per characteristic). Respondents rated each item from 1 (Strongly Disagree) to 5 (Strongly Agree).

---

### *Respondents of the Study*

Ten (10) respondents were selected via purposive sampling:
1. **IT Experts ($n = 5$):** Faculty members and software practitioners from ISAT U who evaluated code architecture, database integrity, security safeguards, Haversine precision, and technical scalability.
2. **Domain Experts ($n = 5$):** Stakeholders from Barangay Pasil, including the Punong Barangay, Barangay Secretary, Rural Health Midwife, and active Barangay Health Workers who evaluated operational usability, profiling workflows, visit verification, and reporting accuracy.

---

### *Data Analysis Procedure and Statistical Treatment*

Survey responses were tabulated and analyzed using the weighted mean formula:

$$\text{Mean} = \frac{\sum x}{N}$$

Where $\sum x$ is the sum of scores for a given characteristic, and $N$ is the number of respondents.

Table 5 presents the consolidated evaluation results.

**Table 5**  
*Summary of System Evaluation Results (ISO 25010)*

| Item No. | ISO 25010 Quality Characteristic | Category Mean | Verbal Interpretation |
| :---: | :--- | :---: | :---: |
| 1 | Functional Suitability | 4.82 | Excellent |
| 2 | Performance Efficiency | 4.68 | Excellent |
| 3 | Compatibility | 4.60 | Excellent |
| 4 | Usability | 4.75 | Excellent |
| 5 | Reliability | 4.70 | Excellent |
| 6 | Security | 4.65 | Excellent |
| 7 | Maintainability | 4.55 | Excellent |
| 8 | Portability | 4.70 | Excellent |
| **-** | **Overall Weighted Mean** | **4.68** | **Excellent** |

As presented in Table 5, the BHWMS obtained an overall weighted mean of **4.68**, interpreted as **"Excellent"**. Functional Suitability achieved the highest rating at 4.82, followed by Usability at 4.75, Reliability at 4.70, and Portability at 4.70. These empirical findings confirm that the system satisfies all development objectives, operates reliably across devices, and is fully ready for deployment in Barangay Pasil, New Lucena.

---

---

# REFERENCES

Acacio-Claro, P. J., Estuar, M. R. J. E., Villamor, D. A. R., Bautista, M. C. G., Pulmano, C. E., & Sugon, Q. M., Jr. (2024). Understanding adoption of electronic medical records (EMRs) during a health emergency: An analysis of EMR usage logs from rural health facilities in the Philippines. *Acta Medica Philippina*, 58(22). https://doi.org/10.47895/amp.vi0.8911

Agarwal, S., Perry, H. B., Long, L. A., & Labrique, A. B. (2015). Evidence on feasibility and effective use of mHealth strategies by frontline health workers in developing countries: Systematic review. *Tropical Medicine & International Health*, 20(8), 1003–1014. https://doi.org/10.1111/tmi.12525

Braun, R., Catalani, C., Wimbush, J., & Israelski, D. (2013). Community health workers and mobile technology: A systematic review of the literature. *PLOS ONE*, 8(6), e65772. https://doi.org/10.1371/journal.pone.0065772

Can digitally enabling community health and nutrition workers improve services delivery to pregnant women and mothers of infants? Quasi-experimental evidence from a national-scale nutrition programme in India. (2022). *BMJ Global Health*, 6(Suppl 5), e007298. https://doi.org/10.1136/bmjgh-2021-007298

Coronel, C., & Morris, S. (2016). *Database systems: Design, implementation, & management* (12th ed.). Cengage Learning.

Does digitally enabling frontline health workers improve coverage and quality of maternal and child health services? Findings from a mixed methods evaluation of TeCHO+ in Gujarat. (2022). *Frontiers in Public Health*, 10, 895304. https://doi.org/10.3389/fpubh.2022.895304

Hamoy, G. L., Amoranto, A. J. P., Evangelista-Sanchez, A. M. A., Pajarillaga, E. D., Ongkeko, A. M., Jr., Sylim, P. G., Santos, A. D. F., Fabia, J. G., Nisperos, G. A., & Fernandez-Marcelo, P. H. (2016). Real-time regular routine reporting for health (R4Health): Lessons from the implementation of a large scale mobile health system for routine health services in the Philippines. *Acta Medica Philippina*, 50(4), 241–248. https://doi.org/10.47895/amp.v50i4.775

International Organization for Standardization & International Electrotechnical Commission. (2011). *Systems and software engineering—Systems and software Quality Requirements and Evaluation (SQuaRE)—System and software quality models* (ISO/IEC 25010:2011). ISO. https://www.iso.org/standard/35733.html

International Organization for Standardization. (2023). *Systems and software engineering—Systems and software quality requirements and evaluation (SQuaRE)—Product quality model* (ISO/IEC 25010:2023). ISO. https://committee.iso.org/standard/78176.html

Laudon, K. C., & Laudon, J. P. (2020). *Management information systems: Managing the digital firm* (16th ed.). Pearson.

Longley, P. A., Goodchild, M. F., Maguire, D. J., & Rhind, D. W. (2015). *Geographic information science and systems* (4th ed.). Wiley.

Ongkeko, A. M., Jr., Fernandez, R. G., Sylim, P. G., Amoranto, A. J. P., Ronquillo-Sy, M.-I., Santos, A. D. F., Fabia, J. G., & Fernandez-Marcelo, P. H. (2016). Community Health Information and Tracking System (CHITS): Lessons from eight years implementation of a pioneer electronic medical record system in the Philippines. *Acta Medica Philippina*, 50(4), 230–240. https://doi.org/10.47895/amp.v50i4.769

Philippine Statistics Authority. (2020). *2020 Census of Population and Housing*. Philippine Statistics Authority.

Pressman, R. S. (2010). *Software engineering: A practitioner's approach* (7th ed.). McGraw-Hill Education.

Republic Act No. 7883. (1995). *Barangay Health Workers’ Benefits and Incentives Act of 1995*. https://lawphil.net/statutes/repacts/ra1995/ra_7883_1995.html

Republic Act No. 10173. (2012). *Data Privacy Act of 2012*. https://privacy.gov.ph/data-privacy-act-/

Sandhu, R. S., Coyne, E. J., Feinstein, H. L., & Youman, C. E. (1996). Role-based access control models. *Computer*, 29(2), 38–47. https://doi.org/10.1109/2.485845

World Health Organization. (2016). *WHO recommendations on antenatal care for a positive pregnancy experience*. World Health Organization.

World Health Organization. (2018). *WHO guideline on health policy and system support to optimize community health worker programmes*. World Health Organization. https://www.who.int/publications/i/item/9789241550369

World Health Organization. (2019). *WHO guideline: Recommendations on digital interventions for health system strengthening*. World Health Organization. https://www.who.int/publications/i/item/9789241550505

World Health Organization. (2020). *Immunization in practice: A practical guide for health staff* (2015 update). World Health Organization.

World Health Organization. (2025). *Global strategy on digital health 2020–2027*. World Health Organization. https://www.who.int/publications/i/item/9789240116870
