package com.example.BugTrackingSystem.repository;

import com.example.BugTrackingSystem.model.Project;

import java.util.List;

public interface ProjectRepository {
    public List<Project> findAllProjects();

    public int saveProject(Project project);

    Project findProjectById(Long project_id);

    public int updateProject(Project project);

    public int deleteProjectById(Long project_id);

    public int deleteAllProjects();
}
