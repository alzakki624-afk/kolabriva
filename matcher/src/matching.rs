use serde::{Deserialize, Serialize};
use std::collections::BTreeSet;

#[derive(Deserialize)]
pub struct MatchRequest {
    required_skills: Vec<String>,
    candidates: Vec<Candidate>,
}

#[derive(Deserialize)]
struct Candidate {
    user_id: u64,
    skills: Vec<String>,
    #[serde(default = "average")]
    availability_score: f32,
    #[serde(default = "average")]
    experience_score: f32,
}

fn average() -> f32 {
    0.5
}

#[derive(Serialize)]
pub struct MatchItem {
    user_id: u64,
    score: f32,
    matched_skills: Vec<String>,
}

fn valid_skill(skill: &str) -> bool {
    !skill.trim().is_empty() && skill.chars().count() <= 40
}

fn normalized(skills: &[String]) -> BTreeSet<String> {
    skills.iter().map(|s| s.trim().to_lowercase()).collect()
}

pub fn rank(request: MatchRequest) -> Result<Vec<MatchItem>, &'static str> {
    if request.required_skills.is_empty()
        || request.required_skills.len() > 12
        || request.candidates.len() > 100
        || !request.required_skills.iter().all(|s| valid_skill(s))
    {
        return Err("Jumlah kandidat atau skill proyek tidak valid.");
    }
    let required = normalized(&request.required_skills);
    let mut ranked = Vec::with_capacity(request.candidates.len());
    for candidate in request.candidates {
        if candidate.skills.len() > 30
            || !candidate.skills.iter().all(|s| valid_skill(s))
            || !(0.0..=1.0).contains(&candidate.availability_score)
            || !(0.0..=1.0).contains(&candidate.experience_score)
        {
            return Err("Skill atau nilai kandidat tidak valid.");
        }
        let found: Vec<_> = required
            .intersection(&normalized(&candidate.skills))
            .cloned()
            .collect();
        let fit = found.len() as f32 / required.len() as f32;
        let score =
            55.0 * fit + 25.0 * candidate.availability_score + 20.0 * candidate.experience_score;
        ranked.push(MatchItem {
            user_id: candidate.user_id,
            matched_skills: found,
            score: (score * 100.).round() / 100.,
        });
    }
    ranked.sort_by(|a, b| {
        b.score
            .total_cmp(&a.score)
            .then_with(|| a.user_id.cmp(&b.user_id))
    });
    Ok(ranked)
}

#[cfg(test)]
mod tests {
    use super::*;
    use serde_json::json;

    #[test]
    fn ranks_normalized_skills_and_breaks_ties_by_user_id() {
        let request = serde_json::from_value(json!({
            "required_skills":[" Foto ", "DESAIN"], "candidates":[
                {"user_id":3, "skills":["foto"]}, {"user_id":1, "skills":["foto", "desain"]},
                {"user_id":2, "skills":["Foto"]}
            ]
        }))
        .unwrap();
        let result = rank(request).unwrap();
        assert_eq!(
            result.iter().map(|item| item.user_id).collect::<Vec<_>>(),
            [1, 2, 3]
        );
        assert_eq!(result[0].score, 77.5);
        assert_eq!(result[0].matched_skills, ["desain", "foto"]);
    }

    #[test]
    fn rejects_out_of_range_candidate_scores() {
        let request = serde_json::from_value(json!({
            "required_skills":["foto"], "candidates":[{"user_id":1,"skills":[],"experience_score":2}]
        })).unwrap();
        assert!(rank(request).is_err());
    }
}
