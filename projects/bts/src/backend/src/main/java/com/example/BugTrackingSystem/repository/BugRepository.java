package com.example.BugTrackingSystem.repository;

import com.example.BugTrackingSystem.model.Bug;

import java.util.List;


public interface BugRepository {

    public int saveBug(Bug bug);
    public List<Bug> findAllBugs();
    public Bug findByBugId(Long bug_id);
    List<Bug> findAllByUserId(Long user_id);

    List<Bug> findAllByProjectId(Long project_id);

    public int updateBug(Bug bug);

    public int deleteBugById(Long bug_id);

    public int deleteAll();
}
