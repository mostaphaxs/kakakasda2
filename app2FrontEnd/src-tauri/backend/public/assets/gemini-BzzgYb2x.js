import{G as M}from"./ai-CZZ1HbHH.js";import{h as f}from"./index-nJSvDO39.js";import"./react-WCNXW_Aj.js";const S="AIzaSyAFodfkRHTvE5Uik-NwwW6ldchQaaWifac",y=()=>{const e=f().ai.gemini_key;return(e&&e!=="•"?e:"")||S},d=e=>f().ai.model_text||e,p=e=>f().ai.model_vision||e,i={getGenerativeModel:e=>new M(y()).getGenerativeModel(e)},w=()=>!y();async function I(){return w(),(await i.getGenerativeModel({model:d("gemini-3-flash-preview")}).generateContent("Réponds uniquement par le mot : OK")).response.text().trim()}async function g(e){return new Promise((t,r)=>{const n=new FileReader;n.onloadend=()=>{const o=n.result.split(",")[1];t({inlineData:{data:o,mimeType:e.type}})},n.onerror=r,n.readAsDataURL(e)})}async function O(e,t){try{w();const r=i.getGenerativeModel({model:p("gemini-3-flash-preview")}),n=await g(e),a=(await(await r.generateContent([t,n])).response).text(),s=a.match(/\{[\s\S]*\}/);if(s)try{return JSON.parse(s[0])}catch(m){return console.error("Failed to parse AI JSON response",m),a}return a}catch(r){throw console.error("AI Analysis Error:",r),r}}async function _(e){try{const t=`Génère un email professionnel et courtois en français pour un client nommé ${e.name}.
        Détails du projet: ${e.project}
        Total à payer: ${e.total} DH
        Montant déjà versé: ${e.paid} DH
        Reste à payer: ${e.remaining} DH
        L'email doit être poli, professionnel, et inviter le client à régulariser sa situation si nécessaire.
        Utilise un ton chaleureux mais formel.
        Réponds uniquement avec le contenu de l'email.`;return(await(await i.getGenerativeModel({model:d("gemini-3-flash-preview")}).generateContent(t)).response).text()}catch(t){throw console.error("Error generating email:",t),t}}async function b(e){try{const t=`Améliore ce message WhatsApp pour le rendre plus professionnel, clair et engageant tout en gardant un ton convivial. 
        Message original: "${e}"
        Réponds uniquement avec le message amélioré.`;return(await(await i.getGenerativeModel({model:d("gemini-3-flash-preview")}).generateContent(t)).response).text()}catch(t){throw console.error("Error improving message:",t),t}}async function D(e){try{const t=`Agis comme un expert en facturation. Reformule cette désignation d'article de facture pour la rendre plus professionnelle et précise : "${e}".
        Réponds uniquement avec la désignation améliorée.`;return(await(await i.getGenerativeModel({model:d("gemini-3-flash-preview")}).generateContent(t)).response).text()}catch(t){throw console.error("Error professionalizing description:",t),t}}async function j(e,t,r){try{return(await(await i.getGenerativeModel({model:d("gemini-3-flash-preview"),systemInstruction:`Tu es l'assistant IA de la "Amical El Ouaha", un système de gestion immobilière et de construction.
            Ton but est d'aider l'utilisateur avec ses données financières, ses projets et ses clients.
            Voici le contexte actuel de l'entreprise :
            ${r}
            Réponds de manière concise, professionnelle et utile.`}).startChat({history:t.map(s=>({role:s.role,parts:[{text:s.parts}]}))}).sendMessage(e)).response).text()}catch(n){throw console.error("Error in AI Chat:",n),n}}async function G(e){try{const t=`Analyses cette facture d'achat. Extraits les informations suivantes au format JSON :
        {
            "invoice_no": "numéro de facture",
            "reference_bon": "référence du bon de commande ou livraison",
            "items": [
                {
                    "designation": "nom de l'article",
                    "qty": quantité (nombre),
                    "unit_price": prix unitaire HT (nombre),
                    "vat_rate": taux de TVA (nombre, ex: 20)
                }
            ]
        }
        Réponds uniquement avec le JSON.`,r=i.getGenerativeModel({model:p("gemini-3-flash-preview")}),n=await g(e),s=(await(await r.generateContent([t,n])).response).text().match(/\{[\s\S]*\}/);if(s)return JSON.parse(s[0]);throw new Error("Impossible d'extraire les données JSON")}catch(t){throw console.error("Error extracting purchase data:",t),t}}async function R(e,t){try{const r=`Analyses cette facture de manière approfondie. 
        1. Extraits : Numéro de facture, Date, Montant TTC.
        2. Identifie le NOM du FOURNISSEUR de manière précise.
        3. Vérifie s'il y a des ANOMALIES (ex: montant inhabituel, date illisible, ratures, apparence suspecte).
        
        Liste des sociétés connues dans le système : [${t.join(", ")}]
        
        Réponds UNIQUEMENT au format JSON :
        {
            "invoice_no": "string",
            "date": "YYYY-MM-DD",
            "amount": number,
            "vendor_name": "nom détecté",
            "matched_vendor": "nom de la société correspondante dans la liste fournie (si match proche, sinon null)",
            "anomaly_detected": boolean,
            "anomaly_description": "explication de l'anomalie si detected est true",
            "confidence_score": number (0-100)
        }`,n=i.getGenerativeModel({model:p("gemini-3-flash-preview")}),o=await g(e),m=(await(await n.generateContent([r,o])).response).text().match(/\{[\s\S]*\}/);if(m)return JSON.parse(m[0]);throw new Error("Impossible d'extraire les données JSON Premium")}catch(r){throw console.error("AI Premium Analysis Error:",r),r}}async function T(e,t,r){try{const n=new Date().toISOString().split("T")[0],o=new Date(Date.now()-864e5).toISOString().split("T")[0],l=`Tu es un assistant de chantier. Extrais les informations d'une commande vocale en français et retourne un JSON structuré.

Commande vocale : "${e}"
Ouvriers : ${JSON.stringify(t.map(c=>({id:c.id,name:c.name})))}
Projets : ${JSON.stringify(r.map(c=>({id:c.id,nom:c.nom_projet})))}
Aujourd'hui : ${n} | Hier : ${o}

Types possibles: "journalier" (1 jour), "periode" (multi-jours), "m2" (mètre carré), "ml" (mètre linéaire), "forfait" (montant fixe)

Réponds UNIQUEMENT avec ce JSON (null si inconnu) :
{"ouvrier_id":"id ou null","terrain_id":"id ou null","type":"journalier|periode|m2|ml|forfait ou null","quantity":"nombre ou null","unit_price":"prix DH ou null","description":"travail effectué","start_date":"YYYY-MM-DD ou null"}`,h=(await i.getGenerativeModel({model:p("gemini-2.0-flash")}).generateContent(l)).response.text().match(/\{[\s\S]*\}/);if(h){const c=JSON.parse(h[0]),v={};for(const[x,u]of Object.entries(c))u!=null&&String(u).trim()!==""&&String(u)!=="null"&&(v[x]=String(u));return v}return{}}catch(n){return console.error("Voice extraction error:",n),{}}}export{O as analyzeDocument,R as analyzeInvoicePremium,G as extractAchatFromImage,T as extractMissionFromVoice,_ as generateClientEmail,j as getChatResponse,b as improveWhatsAppMessage,D as professionalizeDescription,I as testAiConnection};
