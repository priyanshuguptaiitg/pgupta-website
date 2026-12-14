package com.example.BugTrackingSystem.repositoryImpl;

import com.example.BugTrackingSystem.model.Bug;
import com.example.BugTrackingSystem.repository.BugRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.dao.IncorrectResultSizeDataAccessException;
import org.springframework.jdbc.core.BeanPropertyRowMapper;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public class BugRepositoryImpl implements BugRepository {
    @Autowired
    private JdbcTemplate jdbcTemplate;

    @Override
    public int saveBug(Bug bug)
    {
        return jdbcTemplate.update("INSERT INTO bug(title,project_id,user_id,priority,deadline,state) VALUES(?,?,?,?,?,?)",
                new Object[]{ bug.getTitle(),bug.getProject().getProjectId(),bug.getUser().getUserId(),bug.getPriority(),bug.getDeadline(),bug.getState().getValue()});
    }
    @Override
    public List<Bug> findAllBugs()
    {
        return jdbcTemplate.query("SELECT * from bug",BeanPropertyRowMapper.newInstance(Bug.class));

    }
    @Override
    public Bug findByBugId(Long bug_id){
        try{
            Bug bug = jdbcTemplate.queryForObject("SELECT * FROM bug WHERE bug_id=?",BeanPropertyRowMapper.newInstance(Bug.class),bug_id);
            return bug;
        }
        catch(IncorrectResultSizeDataAccessException e) {
            return null;
        }
    }

    @Override
    public List<Bug> findAllByUserId(Long user_id)
    {
        try {
            return jdbcTemplate.query("SELECT * from bug where user_id = ?", BeanPropertyRowMapper.newInstance(Bug.class), user_id);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return null;
        }
    }

    @Override
    public List<Bug> findAllByProjectId(Long project_id)
    {
        try {
            return jdbcTemplate.query("SELECT * from bug where project_id = ?", BeanPropertyRowMapper.newInstance(Bug.class), project_id);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return null;
        }
    }

    @Override
    public int updateBug(Bug bug) {
        return jdbcTemplate.update("UPDATE bug SET title=?,priority=?,deadline=?,state=? WHERE bug_id=?",
                new Object[]{bug.getTitle(),bug.getPriority(),bug.getDeadline(),bug.getState().getValue(),bug.getBugId()});
    }

    @Override
    public int deleteBugById(Long bug_id) {
        return jdbcTemplate.update("DELETE FROM bug WHERE bug_id=?",bug_id);
    }

    @Override
    public int deleteAll() {
        return jdbcTemplate.update("DELETE FROM bug");
    }

}
